<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use Psr\Container\ContainerInterface;
use TheCodingMachine\GraphQLite\AggregateControllerQueryProvider;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestController;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;

use function array_keys;

class AggregateControllerQueryProviderTest extends AbstractQueryProvider
{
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

        $queries = $aggregateQueryProvider->getFields(Operation::Query);
        $this->assertCount(11, $queries);

        $mutations = $aggregateQueryProvider->getFields(Operation::Mutation);
        $this->assertCount(2, $mutations);

        $subscriptions = $aggregateQueryProvider->getFields(Operation::Subscription);
        $this->assertCount(2, $subscriptions);

        $this->assertSame(array_keys($queries), array_keys($this->getFieldsBuilder()->getOperations($controller, Operation::Query)));
        $this->assertSame(array_keys($mutations), array_keys($this->getFieldsBuilder()->getOperations($controller, Operation::Mutation)));
        $this->assertSame(array_keys($subscriptions), array_keys($this->getFieldsBuilder()->getOperations($controller, Operation::Subscription)));
    }

    public function testSubclass(): void
    {
        $provider = new class ([], $this->getFieldsBuilder(), new EmptyContainer()) extends AggregateControllerQueryProvider {
            public function getFields(Operation $operation): array
            {
                return parent::getFields($operation) + ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])];
            }
        };

        $this->assertSame(['extra'], array_keys((new AggregateQueryProvider([$provider]))->getFields(Operation::Query)));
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
            [],
            [],
            new DescriptionResolver(true),
            new FieldAccessorPrefixes(),
        ];
        $fieldsBuilder = new class (...$arguments) extends FieldsBuilder {
            public function getOperations(object $controller, Operation $operation): array
            {
                return ['extra' => new FieldDefinition(['name' => 'extra', 'type' => Type::int()])] + parent::getOperations($controller, $operation);
            }
        };

        $provider = new AggregateControllerQueryProvider([TestController::class], $fieldsBuilder, $container);
        $subscriptions = $provider->getFields(Operation::Subscription);

        $this->assertCount(3, $subscriptions);
        $this->assertArrayHasKey('extra', $subscriptions);
    }
}
