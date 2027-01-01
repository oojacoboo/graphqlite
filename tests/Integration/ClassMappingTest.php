<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputAndNamedType\Report;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputOnly\Draft;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/** Which GraphQL type a PHP class gets, through a whole schema */
final class ClassMappingTest extends TestCase
{
    private const FIXTURES = 'TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\\';

    private function createSchema(string $namespace, TypeMapperInterface|null $typeMapper = null): Schema
    {
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace(self::FIXTURES . $namespace);
        if ($typeMapper !== null) {
            $factory->addTypeMapper($typeMapper);
        }

        $schema = $factory->createSchema();
        $schema->assertValid();

        return $schema;
    }

    /** @return array<string, mixed> */
    private function query(Schema $schema, string $query): array
    {
        return GraphQL::executeQuery($schema, $query)->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'];
    }

    public function testTypeClassExtendingAnInputClass(): void
    {
        $this->assertSame(
            ['account' => ['name' => 'Savings', 'owner' => 'Kate'], 'rename' => 'Checking'],
            $this->query($this->createSchema('InputParent'), '{ account { name owner } rename(account: { name: "Checking" }) }'),
        );
    }

    /** The item type must not make a second type of the class, whose interface would clash with the first */
    public function testIterableClassWithAndWithoutItsItemType(): void
    {
        $this->assertSame(
            ['feed' => ['title' => 'feed'], 'feedOfItems' => ['__typename' => 'PagedFeed', 'title' => 'feed', 'page' => 2]],
            $this->query($this->createSchema('IterableClass'), '{ feed { title } feedOfItems { __typename title ... on PagedFeed { page } } }'),
        );
    }

    /** @param class-string $className */
    #[TestWith(['InputOnly', Draft::class])]
    #[TestWith(['InputAndNamedType', Report::class])]
    public function testInputClassWithoutADefaultTypeAsAnOutputType(string $namespace, string $className): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('cannot map class "' . $className . '" to a known GraphQL type.');
        $this->createSchema($namespace);
    }

    public function testTypeMapperOfAnApplication(): void
    {
        $typeMapper = new class implements TypeMapperInterface {
            private MutableObjectType|null $draft = null;

            /** @return list<class-string> */
            public function getSupportedClasses(): array
            {
                return [Draft::class];
            }

            public function mapClassToType(string $className): MutableObjectType|null
            {
                return $className === Draft::class ? $this->draft() : null;
            }

            public function mapClassToInputType(string $className): null
            {
                return null;
            }

            public function mapNameToType(string $typeName): MutableObjectType|null
            {
                return $typeName === 'DraftText' ? $this->draft() : null;
            }

            private function draft(): MutableObjectType
            {
                return $this->draft ??= new MutableObjectType([
                    'name' => 'DraftText',
                    'fields' => ['shout' => ['type' => Type::string(), 'resolve' => static fn (Draft $draft): string => $draft->text . '!']],
                ], Draft::class);
            }
        };

        $this->assertSame(
            ['draft' => ['shout' => 'Draft!']],
            $this->query($this->createSchema('InputOnly', $typeMapper), 'fragment draft on DraftText { shout } { draft { ...draft } }'),
        );
    }
}
