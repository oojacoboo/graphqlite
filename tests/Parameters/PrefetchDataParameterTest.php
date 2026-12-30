<?php

namespace TheCodingMachine\GraphQLite\Tests\Parameters;

use GraphQL\Deferred;
use GraphQL\Executor\Promise\Adapter\SyncPromiseAdapter;
use GraphQL\Executor\Promise\Promise;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Parameters\PrefetchDataParameter;
use stdClass;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use WeakReference;

use function gc_collect_cycles;

class PrefetchDataParameterTest extends TestCase
{
    public function testResolveWithExistingResult(): void
    {
        $parameter = new PrefetchDataParameter('', function () {
            $this->fail('Should not be called');
        }, []);

        $source = new stdClass();
        $prefetchResult = new stdClass();
        $context = new Context();
        $args = [
            'first' => 'qwe',
            'second' => 'rty'
        ];
        $buffer = $context->getPrefetchBuffer($parameter);

        $buffer->storeResult($source, $prefetchResult, $args);

        $resolvedParameterPromise = $parameter->resolve($source, $args, $context, $this->createStub(ResolveInfo::class));

        self::assertSame([$source], $buffer->getObjectsByArguments($args));
        self::assertSame($prefetchResult, $this->deferredValue($resolvedParameterPromise));
    }

    public function testAnyObjectIsAContext(): void
    {
        $calls = [];
        $parameter = new PrefetchDataParameter('', static function (array $sources) use (&$calls): array {
            $calls[] = $sources;

            return $sources;
        }, []);
        $info = $this->createStub(ResolveInfo::class);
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

    public function testAContextIsNotKept(): void
    {
        $parameter = new PrefetchDataParameter('', static fn (array $sources): array => $sources, []);
        $context = new stdClass();
        $this->deferredValue($parameter->resolve(new stdClass(), [], $context, $this->createStub(ResolveInfo::class)));

        $reference = WeakReference::create($context);
        unset($context);
        gc_collect_cycles();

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

    public function testAParsedOperationIsNotKept(): void
    {
        $parameter = new PrefetchDataParameter('', static fn (array $sources): array => $sources, []);
        $operation = new OperationDefinitionNode([]);
        $info = $this->infoOf($operation);
        $this->deferredValue($parameter->resolve(new stdClass(), [], null, $info));

        $reference = WeakReference::create($operation);
        unset($operation, $info);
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
