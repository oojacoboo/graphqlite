<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use ArrayIterator;
use Error;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\LazyQueryProviderInterface;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryProviderInterface;

use function array_map;

class AggregateQueryProviderTest extends TestCase
{
    /** @return iterable<string, array{Operation}> */
    public static function operations(): iterable
    {
        foreach (Operation::cases() as $operation) {
            yield $operation->value => [$operation];
        }
    }

    #[DataProvider('operations')]
    public function testGetFields(Operation $operation): void
    {
        $first = $this->field('first');
        $second = $this->field('second');
        $providers = ['a' => $this->providerOf($operation, [$first]), 'b' => $this->providerOf($operation, [$second])];

        // The providers may be an array or any other iterable, with string keys too, and nested
        foreach ([$providers, new ArrayIterator($providers), [new AggregateQueryProvider($providers)]] as $queryProviders) {
            $aggregate = new AggregateQueryProvider($queryProviders);

            $this->assertSame(['first' => $first, 'second' => $second], $aggregate->getFields($operation));
            $this->assertSame($first, $aggregate->findField($operation, 'first'));
            $this->assertNull($aggregate->findField($operation, 'nope'));
        }

        $aggregate = new AggregateQueryProvider([]);
        $this->assertSame([], $aggregate->getFields($operation));
        $this->assertNull($aggregate->findField($operation, 'first'));
    }

    #[DataProvider('operations')]
    public function testLastProviderWinsWithAndWithoutKeys(Operation $operation): void
    {
        [$first, $second, $third] = [$this->field('total'), $this->field('total'), $this->field('total')];

        foreach (
            [
                'indexed' => [['total' => $first], ['total' => $second], ['total' => $third]],
                'without keys' => [[$first], [$second], [$third]],
                'mixed' => [['total' => $first], [$second], ['total' => $third]],
                'under another key' => [['total' => $first], ['total' => $second], ['other' => $third]],
            ] as $message => $lists
        ) {
            $aggregate = new AggregateQueryProvider(array_map(fn (array $fields) => $this->providerOf($operation, $fields), $lists));

            $this->assertSame(['total' => $third], $aggregate->getFields($operation), $message);
            $this->assertSame($third, $aggregate->findField($operation, 'total'), $message);
        }
    }

    public function testListIsReadOnceForEachOperation(): void
    {
        $provider = $this->createMock(QueryProviderInterface::class);
        $provider->expects($this->exactly(2))->method('getFields')->willReturnCallback(fn () => [$this->field('total')]);
        $aggregate = new AggregateQueryProvider([$provider]);

        $total = $aggregate->findField(Operation::Query, 'total');
        $this->assertNull($aggregate->findField(Operation::Query, 'nope'));
        $this->assertSame(['total' => $total], $aggregate->getFields(Operation::Query));
        $this->assertNotSame($total, $aggregate->findField(Operation::Mutation, 'total'));
    }

    public function testLazyProviderIsAskedForTheFieldOnly(): void
    {
        $lazyField = $this->field('lazy');
        $lazyProvider = $this->createMock(LazyQueryProviderInterface::class);
        $lazyProvider->expects($this->never())->method('getFields');
        $lazyProvider->method('findField')->willReturnCallback(static fn (Operation $operation, string $name) => $name === 'lazy' ? $lazyField : null);
        $first = $this->field('first');

        $aggregate = new AggregateQueryProvider([
            $this->providerOf(Operation::Query, [$first, $this->field('lazy')]),
            new AggregateQueryProvider([$lazyProvider]),
        ]);

        $this->assertSame($lazyField, $aggregate->findField(Operation::Query, 'lazy'));
        $this->assertSame($first, $aggregate->findField(Operation::Query, 'first'));
    }

    #[TestWith([['total' => ['type' => 'Int']]])]
    #[TestWith([['total' => 'time']])]
    public function testFieldThatIsNotAnObjectFails(array $fields): void
    {
        $this->expectException(Error::class);
        (new AggregateQueryProvider([$this->providerOf(Operation::Query, $fields)]))->getFields(Operation::Query);
    }

    private function field(string $name): FieldDefinition
    {
        return new FieldDefinition(['name' => $name, 'type' => Type::int()]);
    }

    /** @param array<mixed> $fields */
    private function providerOf(Operation $operation, array $fields): QueryProviderInterface
    {
        return new class ($operation, $fields) implements QueryProviderInterface {
            /** @param array<mixed> $fields */
            public function __construct(private readonly Operation $operation, private readonly array $fields)
            {
            }

            public function getFields(Operation $operation): array
            {
                return $operation === $this->operation ? $this->fields : [];
            }
        };
    }
}
