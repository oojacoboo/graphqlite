<?php

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Types\InterfaceFromObjectType;
use TheCodingMachine\GraphQLite\Types\ObjectFromInterfaceType;

use function array_filter;
use function array_keys;
use function sort;

class AnnotatedInterfaceTest extends TestCase
{
    /**
     * @var Schema
     */
    private $schema;

    public function setUp(): void
    {
        $container = new BasicAutoWiringContainer(new EmptyContainer());

        $schemaFactory = new SchemaFactory(new Psr16Cache(new ArrayAdapter()), $container);
        $schemaFactory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\AnnotatedInterfaces');

        $this->schema = $schemaFactory->createSchema();
    }

    public function testClassA(): void
    {
        $this->schema->assertValid();

        $queryString = '
        query {
            classA {
                foo
                bar
                parentValue
                grandFather
                grandMother
            }
        }
        ';

        $result = GraphQL::executeQuery(
            $this->schema,
            $queryString
        );

        $this->assertSame([
            'classA' => [
                'foo' => 'foo',
                'bar' => 'bar',
                'parentValue' => 'parent',
                'grandFather' => 'grandFather',
                'grandMother' => 'grandMother',
            ]
        ], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'] ?? $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['errors']);
    }

    public function testAnnotatedInterfaceWithNotAnnotatedClass(): void
    {
        $queryString = '
        query {
            qux {
                qux
            }
        }
        ';

        $result = GraphQL::executeQuery(
            $this->schema,
            $queryString
        );

        $this->assertSame([
            'qux' => [
                'qux' => 'qux',
            ]
        ], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'] ?? $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['errors']);
    }

    public function testAnnotatedInterfaceWithAnnotatedClass(): void
    {
        $queryString = '
        query {
            classDAsWizInterface {
                wizz
                ... on ClassD {
                    foo
                    bar
                    parentValue
                    classD
                }
            }
        }
        ';

        $result = GraphQL::executeQuery(
            $this->schema,
            $queryString
        );

        $this->assertSame([
            'classDAsWizInterface' => [
                'wizz' => 'wizz',
                'foo' => 'foo',
                'bar' => 'bar',
                'parentValue' => 'parent',
                'classD' => 'classD',
            ]
        ], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'] ?? $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['errors']);
    }

    public function testAClassWithoutATypeResolvesToTheTypeOfItsParent(): void
    {
        $result = GraphQL::executeQuery($this->schema, '{ hierarchy { __typename bar ... on ClassD { classD } } }');

        $this->assertSame([
            'hierarchy' => [
                ['__typename' => 'ClassA', 'bar' => 'bar'],
                ['__typename' => 'ClassA', 'bar' => 'bar'],
                ['__typename' => 'ClassA', 'bar' => 'bar'],
                ['__typename' => 'ClassD', 'bar' => 'bar', 'classD' => 'classD'],
            ],
        ], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data']);
    }

    /** QuxInterface has another interface below it, which gets no generated interface */
    public function testGeneratedInterfaces(): void
    {
        $this->assertSame(['ClassAInterface'], $this->typeNames(InterfaceFromObjectType::class));
    }

    /** An interface with only another interface below it has no type to resolve a value to either */
    public function testObjectTypesAreGeneratedForInterfacesThatNoMappedClassImplements(): void
    {
        $this->assertSame(['QuuxImpl', 'QuxImpl'], $this->typeNames(ObjectFromInterfaceType::class));
        $this->assertSame(['foo', 'bar', 'grandMother', 'grandFather', 'parentValue'], $this->schema->getType('ClassA')->getFieldNames());
    }

    /**
     * @param class-string $typeClass
     *
     * @return list<string> In alphabetical order
     */
    private function typeNames(string $typeClass): array
    {
        $names = array_keys(array_filter($this->schema->getTypeMap(), static fn (Type $type): bool => $type instanceof $typeClass));
        sort($names);

        return $names;
    }
}
