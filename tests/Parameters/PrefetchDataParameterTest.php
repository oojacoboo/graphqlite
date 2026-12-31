<?php

namespace TheCodingMachine\GraphQLite\Tests\Parameters;

use GraphQL\Deferred;
use GraphQL\Executor\Promise\Adapter\SyncPromiseAdapter;
use GraphQL\Executor\Promise\Promise;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Type\Definition\ResolveInfo;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TheCodingMachine\GraphQLite\Parameters\PrefetchDataParameter;
use stdClass;
use TheCodingMachine\GraphQLite\Context\Context;
use WeakReference;

use function count;
use function gc_collect_cycles;

class PrefetchDataParameterTest extends TestCase
{
    public function testResolveWithExistingResult(): void
    {
        $calls = 0;
        $parameter = new PrefetchDataParameter('', static function () use (&$calls): stdClass {
            $calls++;

            return new stdClass();
        }, []);

        $source = new stdClass();
        $context = new Context();
        $args = ['first' => 'qwe', 'second' => 'rty'];
        $info = $this->infoOf(new OperationDefinitionNode([]));

        $result = $this->deferredValue($parameter->resolve($source, $args, $context, $info));

        self::assertSame($result, $this->deferredValue($parameter->resolve($source, $args, $context, $info)));
        self::assertSame(1, $calls);
    }

    public function testAnyObjectIsAContext(): void
    {
        $calls = [];
        $parameter = new PrefetchDataParameter('', static function (array $sources) use (&$calls): array {
            $calls[] = $sources;

            return $sources;
        }, []);
        $info = $this->infoOf(new OperationDefinitionNode([]));
        [$first, $second] = [new stdClass(), new stdClass()];
        $context = new stdClass();

        $promises = [
            $parameter->resolve($first, [], $context, $info),
            $parameter->resolve($second, [], $context, $info),
            // Another context is another operation, with a batch of its own
            $parameter->resolve($first, [], new class {
            }, $info),
        ];

        self::assertSame([$first, $second], $this->deferredValue($promises[0]));
        self::assertSame([$first, $second], $this->deferredValue($promises[1]));
        self::assertSame([$first], $this->deferredValue($promises[2]));
        self::assertSame([[$first, $second], [$first]], $calls);
    }

    public function testOperationsThatShareAContextShareNothing(): void
    {
        $calls = [];
        $parameter = new PrefetchDataParameter('', static function (array $sources) use (&$calls): int {
            $calls[] = $sources;

            return count($calls);
        }, []);
        [$first, $second] = [new stdClass(), new stdClass()];
        $context = new Context();
        $info = $this->infoOf(new OperationDefinitionNode([]));
        $otherInfo = $this->infoOf(new OperationDefinitionNode([]));

        $promises = [
            $parameter->resolve($first, [], $context, $info),
            $parameter->resolve($first, [], $context, $otherInfo),
            $parameter->resolve($second, [], $context, $info),
        ];

        self::assertSame(1, $this->deferredValue($promises[0]));
        self::assertSame(2, $this->deferredValue($promises[1]));
        self::assertSame(1, $this->deferredValue($promises[2]));
        self::assertSame([[$first, $second], [$first]], $calls);

        $laterInfo = $this->infoOf(new OperationDefinitionNode([]));
        self::assertSame(3, $this->deferredValue($parameter->resolve($first, [], $context, $laterInfo)));
    }

    public function testAContextIsNotKept(): void
    {
        $parameter = new PrefetchDataParameter('', static fn (array $sources): array => $sources, []);
        $context = new stdClass();
        $this->deferredValue($parameter->resolve(new stdClass(), [], $context, $this->infoOf(new OperationDefinitionNode([]))));

        $reference = WeakReference::create($context);
        unset($context);
        gc_collect_cycles();

        self::assertNull($reference->get());
    }

    public function testAContextThatASourceRefersToIsNotKept(): void
    {
        $parameter = new PrefetchDataParameter('', static fn (array $sources): int => count($sources), []);
        $context = new stdClass();
        $source = new stdClass();
        $source->context = $context;
        self::assertSame(1, $this->deferredValue($parameter->resolve($source, [], $context, $this->infoOf(new OperationDefinitionNode([])))));

        $reference = WeakReference::create($context);
        // Without a garbage collection: the batch drops its sources, so nothing leads back to the context
        unset($context, $source);

        self::assertNull($reference->get());
    }

    #[TestWith([null])]
    #[TestWith([['user' => 1]])]
    public function testWithoutAContextObjectTheParsedOperationHoldsTheBatch(array|null $context): void
    {
        $calls = [];
        $parameter = new PrefetchDataParameter('', static function (array $sources) use (&$calls): array {
            $calls[] = $sources;

            return $sources;
        }, []);
        [$first, $second] = [new stdClass(), new stdClass()];
        $info = $this->infoOf(new OperationDefinitionNode([]));

        $promises = [
            $parameter->resolve($first, [], $context, $info),
            $parameter->resolve($second, [], $context, $info),
            // Another parsed operation is another execution, with a batch of its own
            $parameter->resolve($first, [], $context, $this->infoOf(new OperationDefinitionNode([]))),
        ];

        self::assertSame([$first, $second], $this->deferredValue($promises[0]));
        self::assertSame([$first, $second], $this->deferredValue($promises[1]));
        self::assertSame([$first], $this->deferredValue($promises[2]));
        self::assertSame([[$first, $second], [$first]], $calls);
    }

    #[TestWith([null])]
    #[TestWith([new Context()])]
    public function testAParsedOperationIsNotKept(object|null $context): void
    {
        $parameter = new PrefetchDataParameter('', static fn (array $sources): array => $sources, []);
        $operation = new OperationDefinitionNode([]);
        $info = $this->infoOf($operation);
        $this->deferredValue($parameter->resolve(new stdClass(), [], $context, $info));

        $reference = WeakReference::create($operation);
        unset($operation, $info);
        gc_collect_cycles();

        self::assertNull($reference->get());
    }

    public function testTheOperationOfAFailedPrefetchIsNotKept(): void
    {
        $parameter = new PrefetchDataParameter('', static fn (array $sources): never => throw new RuntimeException('No books'), []);
        $context = new Context();
        $operation = new OperationDefinitionNode([]);
        $info = $this->infoOf($operation);

        try {
            $this->deferredValue($parameter->resolve(new stdClass(), [], $context, $info));
            self::fail('The prefetch method throws');
        } catch (RuntimeException $e) {
            self::assertSame('No books', $e->getMessage());
        }

        $reference = WeakReference::create($operation);
        unset($operation, $info, $e);
        gc_collect_cycles();

        self::assertNull($reference->get());
    }

    private function infoOf(OperationDefinitionNode $operation): ResolveInfo
    {
        $info = $this->createStub(ResolveInfo::class);
        $info->operation = $operation;

        return $info;
    }

    private function deferredValue(Deferred $promise): mixed
    {
        $syncPromiseAdapter = new SyncPromiseAdapter();

        return $syncPromiseAdapter->wait(new Promise($promise, $syncPromiseAdapter));
    }
}
