<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\GraphQL;
use GraphQL\Type\Definition\CustomScalarType;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\SchemaConfig;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryProviderInterface;
use TheCodingMachine\GraphQLite\Schema;

use function array_diff_key;
use function strtolower;

class SchemaTest extends AbstractQueryProvider
{

    public function testEmptyQuery(): void
    {
        $queryProvider = new class implements QueryProviderInterface {
            public function getFields(Operation $operation): array
            {
                return [];
            }
        };

        $schema = new Schema($queryProvider, $this->getTypeMapper(), $this->getTypeResolver(), $this->getRootTypeMapper());

        $fields = $schema->getQueryType()->getFields();
        $this->assertArrayHasKey('dummyQuery', $fields);
        $this->assertSame('A placeholder query used by thecodingmachine/graphqlite when there are no declared queries.', $fields['dummyQuery']->description);
        $resolve = $fields['dummyQuery']->resolveFn;
        $this->assertSame('This is a placeholder query. Please create a query using the "Query" attribute.', $resolve());

        $fields = $schema->getMutationType()->getFields();
        $this->assertArrayHasKey('dummyMutation', $fields);
        $this->assertSame('A placeholder query used by thecodingmachine/graphqlite when there are no declared mutations.', $fields['dummyMutation']->description);
        $resolve = $fields['dummyMutation']->resolveFn;
        $this->assertSame('This is a placeholder mutation. Please create a mutation using the "Mutation" attribute.', $resolve());

        $fields = $schema->getSubscriptionType()->getFields();
        $this->assertArrayHasKey('dummySubscription', $fields);
        $this->assertSame('A placeholder query used by thecodingmachine/graphqlite when there are no declared subscriptions.', $fields['dummySubscription']->description);
        $resolve = $fields['dummySubscription']->resolveFn;
        $this->assertSame('This is a placeholder subscription. Please create a subscription using the "Subscription" attribute.', $resolve());
    }

    public function testReturningAScalarDoesNotBuildTheOutputTypes(): void
    {
        $typeMapper = $this->createMock(RecursiveTypeMapperInterface::class);
        $typeMapper->expects($this->never())->method('getOutputTypes');

        $schema = new Schema(new AggregateQueryProvider([]), $typeMapper, $this->getTypeResolver(), $this->getRootTypeMapper());

        $this->assertArrayHasKey('data', GraphQL::executeQuery($schema, '{ dummyQuery }')->toArray());
    }

    public function testKeepsScalarOverridesOfTheConfig(): void
    {
        $string = new CustomScalarType(['name' => 'String', 'serialize' => static fn () => 'overridden']);
        $config = SchemaConfig::create()->setScalarOverrides([$string]);

        $schema = new Schema(new AggregateQueryProvider([]), $this->getTypeMapper(), $this->getTypeResolver(), $this->getRootTypeMapper(), $config);

        $this->assertSame(['data' => ['dummyQuery' => 'overridden']], GraphQL::executeQuery($schema, '{ dummyQuery }')->toArray());
    }

    /** Its lists are the authority, even though the aggregate it wraps can find a field by name. */
    public function testFieldsRemovedByAProviderThatWrapsAnAggregateAreUnknown(): void
    {
        $fields = [];
        foreach (['visible', 'removed'] as $name) {
            $fields[$name] = new FieldDefinition(['name' => $name, 'type' => Type::string(), 'resolve' => static fn () => $name]);
        }
        $provider = $this->createStub(QueryProviderInterface::class);
        $provider->method('getFields')->willReturn($fields);

        $queryProvider = new class (new AggregateQueryProvider([$provider])) implements QueryProviderInterface {
            public function __construct(private readonly AggregateQueryProvider $queryProvider)
            {
            }

            public function getFields(Operation $operation): array
            {
                return array_diff_key($this->queryProvider->getFields($operation), ['removed' => true]);
            }
        };

        $schema = new Schema($queryProvider, $this->getTypeMapper(), $this->getTypeResolver(), $this->getRootTypeMapper());

        foreach (['Query', 'Mutation', 'Subscription'] as $typeName) {
            $operation = strtolower($typeName);
            $this->assertArrayNotHasKey('errors', GraphQL::executeQuery($schema, $operation . ' { visible }')->toArray());
            $this->assertSame(
                'Cannot query field "removed" on type "' . $typeName . '".',
                GraphQL::executeQuery($schema, $operation . ' { removed }')->toArray()['errors'][0]['message'],
            );
        }
    }
}
