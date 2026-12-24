<?php

namespace TheCodingMachine\GraphQLite\Tests;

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
                QueryProviderInterface::class . '@anonymous only provides fields through getQueries(), getMutations() and '
                . 'getSubscriptions(), which GraphQLite 9 no longer calls. Add getFields(Operation $operation) and let the '
                . 'three methods call it.',
            ],
            $this->collectDeprecations(fn () => new AggregateQueryProvider([$this->getMockQueryProvider()])),
        );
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
        $this->assertStringStartsWith(AggregateQueryProvider::class . '@anonymous only provides fields through', $notices[0]);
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
}
