<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use Psr\Container\ContainerInterface;
use TheCodingMachine\GraphQLite\AggregateControllerQueryProvider;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewarePipe;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewarePipe;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestController;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;

use function array_keys;
use function get_debug_type;

class AggregateControllerQueryProviderTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    public function testAggregate(): void
    {
        $controller = new TestController();

        $container = new class([ 'controller' => $controller ]) implements ContainerInterface {

            public function __construct(private array $controllers)
            {
            }

            public function get($id):mixed
            {
                return $this->controllers[$id];
            }

            public function has($id):bool
            {
                return isset($this->controllers[$id]);
            }
        };

        $aggregateQueryProvider = new AggregateControllerQueryProvider([ 'controller' ], $this->getFieldsBuilder(), $container);

        $queries = $aggregateQueryProvider->getQueries();
        $this->assertCount(11, $queries);

        $mutations = $aggregateQueryProvider->getMutations();
        $this->assertCount(2, $mutations);

        $subscriptions = $aggregateQueryProvider->getSubscriptions();
        $this->assertCount(2, $subscriptions);

        $this->assertSame(array_keys($queries), array_keys($aggregateQueryProvider->getFields(Operation::Query)));
        $this->assertSame(array_keys($mutations), array_keys($aggregateQueryProvider->getFields(Operation::Mutation)));
        $this->assertSame(array_keys($subscriptions), array_keys($aggregateQueryProvider->getFields(Operation::Subscription)));
        $this->assertSame(array_keys($queries), array_keys($this->getFieldsBuilder()->getOperations($controller, Operation::Query)));
        $this->assertSame(array_keys($mutations), array_keys($this->getFieldsBuilder()->getOperations($controller, Operation::Mutation)));
        $this->assertSame(array_keys($subscriptions), array_keys($this->getFieldsBuilder()->getOperations($controller, Operation::Subscription)));
    }

    public function testSubclassForBothVersions(): void
    {
        $this->assertProvidesExtraField([], new class ([], $this->getFieldsBuilder(), new EmptyContainer()) extends AggregateControllerQueryProvider {
            public function getFields(Operation $operation): array
            {
                return parent::getFields($operation) + ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])];
            }

            public function getQueries(): array
            {
                return $this->getFields(Operation::Query);
            }
        });
        $this->assertProvidesExtraField([], new class ([], $this->getFieldsBuilder(), new EmptyContainer()) extends AggregateControllerQueryProvider {
            public function getFields(Operation $operation): array
            {
                return parent::getFields($operation) + ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])];
            }
        });
    }

    public function testSubclassWrittenForVersion8(): void
    {
        $provider = new class ([], $this->getFieldsBuilder(), new EmptyContainer()) extends AggregateControllerQueryProvider {
            public function getQueries(): array
            {
                return parent::getQueries() + ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])];
            }
        };

        $this->assertProvidesExtraField([
            get_debug_type($provider) . ' only provides fields through getQueries(), getMutations() and getSubscriptions(), which GraphQLite 9 no '
            . 'longer calls. Add getFields(Operation $operation) and let the three methods call it.',
        ], $provider);
    }

    /** @param list<string> $notices */
    private function assertProvidesExtraField(array $notices, AggregateControllerQueryProvider $provider): void
    {
        $this->assertSame($notices, $this->collectDeprecations(function () use ($provider): void {
            $this->assertSame(['extra'], array_keys((new AggregateQueryProvider([$provider]))->getQueries()));
        }));
    }

    public function testFieldsBuilderOverrides(): void
    {
        $controller = new TestController();
        $container = new LazyContainer([TestController::class => static fn () => $controller]);
        $arguments = [
            $this->getAnnotationReader(),
            $this->getTypeMapper(),
            $this->getArgumentResolver(),
            $this->getTypeResolver(),
            $this->getDocBlockFactory(),
            new NamingStrategy(),
            $this->getRootTypeMapper(),
            $this->getParameterMiddlewarePipe(),
            new FieldMiddlewarePipe(),
            new InputFieldMiddlewarePipe(),
            new DescriptionResolver(true),
            new FieldAccessorPrefixes(),
        ];
        $forBothVersions = new class (...$arguments) extends FieldsBuilder {
            public function getOperations(object $controller, Operation $operation): array
            {
                return ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])] + parent::getOperations($controller, $operation);
            }

            public function getSubscriptions(object $controller): array
            {
                return $this->getOperations($controller, Operation::Subscription);
            }
        };
        $forVersion8 = new class (...$arguments) extends FieldsBuilder {
            public function getSubscriptions(object $controller): array
            {
                return ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])] + parent::getSubscriptions($controller);
            }
        };

        foreach ([$forBothVersions, $forVersion8] as $fieldsBuilder) {
            $provider = new AggregateControllerQueryProvider([TestController::class], $fieldsBuilder, $container);

            $this->assertCount(3, $provider->getSubscriptions());
            $this->assertArrayHasKey('extra', $provider->getFields(Operation::Subscription));
        }
    }
}
