<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryField;
use TheCodingMachine\GraphQLite\QueryProviderInterface;

class AggregateQueryProviderTest extends TestCase
{
    use CollectsDeprecations;

    private function getMockQueryProvider(): QueryProviderInterface
    {
        return new class implements QueryProviderInterface {
            public function getQueries(): array
            {
                $queryFieldRef = new ReflectionClass(QueryField::class);
                return [ $queryFieldRef->newInstanceWithoutConstructor() ];
            }

            public function getMutations(): array
            {
                $queryFieldRef = new ReflectionClass(QueryField::class);
                return [ $queryFieldRef->newInstanceWithoutConstructor() ];
            }

            public function getSubscriptions(): array
            {
                $queryFieldRef = new ReflectionClass(QueryField::class);
                return [ $queryFieldRef->newInstanceWithoutConstructor() ];
            }
        };
    }

    public function testGetQueries(): void
    {
        $aggregateQueryProvider = new AggregateQueryProvider([$this->getMockQueryProvider(), $this->getMockQueryProvider()]);
        $this->assertCount(2, $aggregateQueryProvider->getQueries());

        $aggregateQueryProvider = new AggregateQueryProvider([]);
        $this->assertCount(0, $aggregateQueryProvider->getQueries());
    }

    public function testGetMutations(): void
    {
        $aggregateQueryProvider = new AggregateQueryProvider([$this->getMockQueryProvider(), $this->getMockQueryProvider()]);
        $this->assertCount(2, $aggregateQueryProvider->getMutations());

        $aggregateQueryProvider = new AggregateQueryProvider([]);
        $this->assertCount(0, $aggregateQueryProvider->getMutations());
    }

    public function testGetSubscriptions(): void
    {
        $aggregateQueryProvider = new AggregateQueryProvider([$this->getMockQueryProvider(), $this->getMockQueryProvider()]);
        $this->assertCount(2, $aggregateQueryProvider->getSubscriptions());

        $aggregateQueryProvider = new AggregateQueryProvider([]);
        $this->assertCount(0, $aggregateQueryProvider->getSubscriptions());
    }

    public function testProviderWithoutGetFieldsIsDeprecated(): void
    {
        $this->assertSame(
            [
                QueryProviderInterface::class . '@anonymous has getQueries(), getMutations() or getSubscriptions() without a '
                . 'public getFields(Operation $operation) in the same class. GraphQLite 9 only calls getFields(). Add it there and '
                . 'let the three methods call it.',
            ],
            $this->collectDeprecations(fn () => new AggregateQueryProvider([$this->getMockQueryProvider()])),
        );
    }

    public function testProviderWithAPrivateGetFieldsIsDeprecated(): void
    {
        $provider = new class implements QueryProviderInterface {
            public function getQueries(): array
            {
                return $this->getFields();
            }

            public function getMutations(): array
            {
                return $this->getFields();
            }

            public function getSubscriptions(): array
            {
                return $this->getFields();
            }

            private function getFields(): array
            {
                return [];
            }
        };

        $notices = $this->collectDeprecations(static fn () => new AggregateQueryProvider([$provider]));
        $this->assertCount(1, $notices);
        $this->assertStringContainsString('without a public getFields(Operation $operation) in the same class', $notices[0]);
    }

    public function testGetterOverriddenBelowGetFieldsIsDeprecated(): void
    {
        $provider = new class ([]) extends AggregateQueryProvider {
            public function getMutations(): array
            {
                return [];
            }
        };

        $notices = $this->collectDeprecations(static fn () => new AggregateQueryProvider([$provider]));
        $this->assertCount(1, $notices);
        $this->assertStringStartsWith(AggregateQueryProvider::class . '@anonymous has getQueries(), getMutations() or getSubscriptions() without', $notices[0]);
    }

    public function testSubclassIsDeprecated(): void
    {
        $this->assertSame(
            [AggregateQueryProvider::class . '@anonymous extends AggregateQueryProvider, which is final in GraphQLite 9. Implement QueryProviderInterface and wrap one.'],
            $this->collectDeprecations(static fn () => new class ([]) extends AggregateQueryProvider {
            }),
        );
        $this->assertSame([], $this->collectDeprecations(static fn () => new AggregateQueryProvider([])));
    }

    public function testProviderForBothVersions(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $field = (new ReflectionClass(QueryField::class))->newInstanceWithoutConstructor();
            $provider = new class ($field) implements QueryProviderInterface {
                public function __construct(private readonly QueryField $field)
                {
                }

                public function getFields(Operation $operation): array
                {
                    return match ($operation) {
                        Operation::Query => [$this->field],
                        Operation::Mutation, Operation::Subscription => [],
                    };
                }

                public function getQueries(): array
                {
                    return $this->getFields(Operation::Query);
                }

                public function getMutations(): array
                {
                    return $this->getFields(Operation::Mutation);
                }

                public function getSubscriptions(): array
                {
                    return $this->getFields(Operation::Subscription);
                }
            };

            // The library's own providers are asked the same way
            $aggregate = new AggregateQueryProvider([new AggregateQueryProvider([$provider])]);

            $this->assertSame([$field], $aggregate->getQueries());
            $this->assertSame([$field], $aggregate->getFields(Operation::Query));
            $this->assertSame([], $aggregate->getFields(Operation::Mutation));
            $this->assertSame([], $aggregate->getFields(Operation::Subscription));
        }));
    }

    /** @param array<mixed> $fields */
    private function providerOf(array $fields): QueryProviderInterface
    {
        return new class ($fields) implements QueryProviderInterface {
            /** @param array<mixed> $fields */
            public function __construct(private readonly array $fields)
            {
            }

            public function getFields(Operation $operation): array
            {
                return $this->fields;
            }

            public function getQueries(): array
            {
                return $this->fields;
            }

            public function getMutations(): array
            {
                return $this->fields;
            }

            public function getSubscriptions(): array
            {
                return $this->fields;
            }
        };
    }

    #[TestWith([['total' => ['type' => 'Int']]])]
    #[TestWith([[['name' => 'total', 'type' => 'Int']]])]
    public function testFieldThatIsNotAnObjectIsReported(array $fields): void
    {
        $field = new FieldDefinition(['name' => 'total', 'type' => Type::int()]);
        $aggregate = new AggregateQueryProvider([
            $this->providerOf([$field]),
            new AggregateQueryProvider([$this->providerOf($fields)]),
        ]);

        foreach (['getQueries', 'getMutations', 'getSubscriptions'] as $getter) {
            $this->assertSame(
                [
                    QueryProviderInterface::class . '@anonymous returns a field that is not a FieldDefinition object. '
                    . 'GraphQLite 9 refuses it. Wrap it: new FieldDefinition([...]).',
                ],
                $this->collectDeprecations(fn () => $this->assertCount(2, $aggregate->$getter())),
            );
        }
    }

    /** A request for one field does not merge the lists */
    public function testFieldsOfARequestForOneFieldAreReportedToo(): void
    {
        $total = new FieldDefinition(['name' => 'total', 'type' => Type::int()]);
        $count = new FieldDefinition(['name' => 'count', 'type' => Type::int()]);

        foreach (['findQuery', 'findMutation', 'findSubscription'] as $finder) {
            $arrays = new AggregateQueryProvider([$this->providerOf(['total' => $total, 'other' => ['type' => 'Int']])]);
            $this->assertSame(
                [
                    QueryProviderInterface::class . '@anonymous returns a field that is not a FieldDefinition object. '
                    . 'GraphQLite 9 refuses it. Wrap it: new FieldDefinition([...]).',
                ],
                $this->collectDeprecations(fn () => $this->assertSame($total, $arrays->$finder('total'))),
            );

            $objects = new AggregateQueryProvider([$this->providerOf(['total' => $total, 'count' => $count])]);
            $this->assertSame([], $this->collectDeprecations(fn () => $this->assertSame($count, $objects->$finder('count'))));
        }
    }

    public function testFieldThatAnotherProviderAnswersInVersion9IsReported(): void
    {
        $fields = [];
        foreach (['first', 'second', 'third'] as $description) {
            $fields[] = new FieldDefinition(['name' => 'total', 'type' => Type::int(), 'description' => $description]);
        }
        // The key "total" keeps its place in front of the second field, so the second one is used now
        $aggregate = new AggregateQueryProvider([
            $this->providerOf(['total' => $fields[0]]),
            $this->providerOf([$fields[1]]),
            $this->providerOf(['total' => $fields[2]]),
        ]);

        foreach (['getQueries', 'getMutations', 'getSubscriptions'] as $getter) {
            $this->assertSame(
                [
                    'Field "total" comes from more than one query provider. GraphQLite 9 always uses the last one and ignores '
                    . 'array keys, which gives another field than now. Index the lists by field name, or remove the duplicate.',
                ],
                $this->collectDeprecations(fn () => $this->assertSame(['total' => $fields[2], 0 => $fields[1]], $aggregate->$getter())),
            );
        }
    }

    public function testDuplicateFieldThatStaysTheSameRaisesNothing(): void
    {
        $first = new FieldDefinition(['name' => 'total', 'type' => Type::int()]);
        $second = new FieldDefinition(['name' => 'total', 'type' => Type::int()]);
        $third = new FieldDefinition(['name' => 'total', 'type' => Type::int()]);

        $this->assertSame([], $this->collectDeprecations(function () use ($first, $second, $third): void {
            // Indexed by field name, as the notice asks for
            $indexed = new AggregateQueryProvider([
                $this->providerOf(['total' => $first]),
                $this->providerOf(['total' => $second]),
                $this->providerOf(['total' => $third]),
            ]);
            $this->assertSame(['total' => $third], $indexed->getQueries());

            $withoutKeys = new AggregateQueryProvider([$this->providerOf([$first]), $this->providerOf([$second])]);
            $this->assertSame([$first, $second], $withoutKeys->getQueries());
        }));
    }
}
