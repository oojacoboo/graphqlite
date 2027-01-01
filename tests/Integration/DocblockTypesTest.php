<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\FieldDefinition;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\LastCallRecorder;

use function array_map;

/** What a native type and its docblock publish together: null, void, closures, lists, iterable classes and unions. */
final class DocblockTypesTest extends TestCase
{
    private const FIXTURES = 'TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\\';
    private const MODELS = self::FIXTURES . 'Models\\';

    public function testPublishedTypes(): void
    {
        $schema = $this->createSchema('Published');
        $schema->assertValid();

        $this->assertEquals([
            'listOfArray' => '[Item!]!',
            'nullableListOfArray' => '[Item!]',
            'listOfGeneric' => '[Item!]!',
            'iterableOfArray' => '[Item!]!',
            'iterableOfGeneric' => '[Item!]!',
            'iterableOrListOfArray' => '[Item!]!',
            'iterableOrArray' => '[Item!]!',
            'generator' => '[Item!]!',
            'traversable' => '[Item!]!',
            'iterableOrFeed' => 'Feed!',
            'feedOfArray' => 'Feed!',
            'feedOfGeneric' => '[Item!]!',
            'result' => 'PorpaginasResult_Item!',
            'feedOrItem' => 'UnionFeedItem!',
            'feedByOutputType' => 'Feed',
            'genericItem' => 'Item!',
            'page' => 'Page!',
            'pageOfMixed' => 'Page!',
            'nullablePage' => 'Page',
            'pageOrLastPage' => 'Page!',
            'pageByOutputType' => '[Item!]!',
            'docblockVoid' => 'Void',
            'closure' => 'Item!',
            'closureOfNullable' => 'Item',
            'closureOfItemOrNull' => 'Item',
            'closureOfArray' => '[Item!]!',
            'closureOfNullableArray' => '[Item!]',
            'nullableClosure' => 'Item',
            'closureOfVoid' => 'Void',
            'numbers' => 'Boolean!',
            'listInput' => 'Boolean!',
            'listOrArrayInput' => 'Boolean!',
            'listOrIterableInput' => 'Boolean!',
            'listOfOutputInput' => 'Boolean!',
        ], array_map(static fn (FieldDefinition $field): string => $field->getType()->toString(), $schema->getQueryType()->getFields()));
        $this->assertSame('Void', $schema->getMutationType()->getField('touch')->getType()->toString());
        $this->assertSame('Void', $this->createSchema('Published')->getType('Void')->name);
    }

    #[TestWith(['numbers', 'optional', 'Int'])]
    #[TestWith(['numbers', 'nullable', 'Int'])]
    #[TestWith(['listInput', 'list', 'InputListInput!'])]
    #[TestWith(['listOrArrayInput', 'list', 'InputListInput!'])]
    #[TestWith(['listOrIterableInput', 'list', 'InputListInput!'])]
    #[TestWith(['listOfOutputInput', 'list', 'InputListInput!'])]
    public function testPublishedArguments(string $query, string $argument, string $expected): void
    {
        $field = $this->createSchema('Published')->getQueryType()->getField($query);

        $this->assertSame($expected, $field->getArg($argument)->getType()->toString());
    }

    #[TestWith(['feedOrBoolean', 'you can only use union types between objects. These types cannot be used in union types: Feed!, Boolean!'])]
    #[TestWith(['feedOrFalse', 'you can only use union types between objects. These types cannot be used in union types: Feed!, Boolean!'])]
    #[TestWith(['listOfArrayOrFeed', '"\\' . self::MODELS . 'ItemList" is iterable. Please provide a more specific type.'])]
    #[TestWith(['listAlone', '"\\' . self::MODELS . 'ItemList" is iterable. Please provide a more specific type.'])]
    #[TestWith(['listOrItem', '"\\' . self::MODELS . 'ItemList" is iterable. Please provide a more specific type.'])]
    #[TestWith(['iterableOrItem', 'the value must be iterable, but its computed GraphQL type (Item) is not a list.'])]
    #[TestWith(['catalogOrItem', 'you can only use union types between objects. These types cannot be used in union types: CatalogInterface!, Item!'])]
    #[TestWith(['genericBox', 'cannot map class "' . self::MODELS . 'Box" to a known GraphQL type.'])]
    #[TestWith(['closureWithoutDocblock', 'Closure() type-hint must specify its return type.'])]
    #[TestWith(['closureWithParameter', 'Closure() type-hint must not specify any parameters.'])]
    #[TestWith(['callable', 'callable() type-hint is not supported.'])]
    #[TestWith(['voidInput', 'type "Void" must be an output type.'])]
    #[TestWith(['closureInput', 'Closure() type-hint can only be used as output type.'])]
    #[TestWith(['nativeClosureInput', 'parameter is type-hinted to "\Closure|'])]
    #[TestWith(['genericInput', "don't know how to handle type \ArrayObject<\\" . self::MODELS . 'ItemInput>'])]
    #[TestWith(['listOrItemInput', 'parameter is type-hinted to "\\' . self::MODELS . 'InputList|\\' . self::MODELS . 'ItemInput"'])]
    #[TestWith(['listOfTwoArraysInput', 'parameter is type-hinted to "\\' . self::MODELS . 'InputList|\\' . self::MODELS . 'ItemInput[]|int[]"'])]
    #[TestWith(['listOrArrayWithItemsInput', 'parameter is type-hinted to "\\' . self::MODELS . 'InputList|array|\\' . self::MODELS . 'ItemInput[]"'])]
    public function testRefusedTypes(string $query, string $message): void
    {
        $queryType = $this->createSchema('Refused')->getQueryType();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage($message);
        $queryType->getField($query);
    }

    public function testValuesOfAUnionWithAnIterableClass(): void
    {
        $schema = $this->createSchema('Published');
        $query = 'query ($feed: Boolean!) { feedOrItem(feed: $feed) { __typename ... on Feed { title } ... on Item { name } } }';

        $this->assertSame(['feedOrItem' => ['__typename' => 'Feed', 'title' => 'feed']], $this->execute($schema, $query, ['feed' => true]));
        $this->assertSame(['feedOrItem' => ['__typename' => 'Item', 'name' => 'item']], $this->execute($schema, $query, ['feed' => false]));
    }

    public function testValuesOfVoidAndClosures(): void
    {
        $schema = $this->createSchema('Published');

        $this->assertSame(['touch' => null], $this->execute($schema, 'mutation { touch }'));
        $this->assertSame(
            ['closure' => ['name' => 'item'], 'closureOfArray' => [['name' => 'item']], 'nullableClosure' => null, 'closureOfVoid' => null],
            $this->execute($schema, '{ closure { name } closureOfArray { name } nullableClosure { name } closureOfVoid }'),
        );
    }

    #[TestWith(['page', 'Page', 'Item'])]
    #[TestWith(['pageOfMixed', 'Page', null])]
    #[TestWith(['genericItem', 'Item', 'Feed'])]
    #[TestWith(['listOfArray', 'ItemList', 'Item'])]
    #[TestWith(['listInput', 'InputList', 'ItemInput'])]
    public function testACustomRootTypeMapperGetsTheItemType(string $query, string $class, string|null $itemType): void
    {
        $recorder = new LastCallRecorder();
        $this->createSchema('Published', $recorder)->getQueryType()->getField($query);

        $this->assertSame(['\\' . self::MODELS . $class, $itemType], $recorder->lastCall);
    }

    private function createSchema(string $controllers, RootTypeMapperFactoryInterface|null $rootTypeMapperFactory = null): Schema
    {
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace(self::FIXTURES . 'Models')
            ->addNamespace(self::FIXTURES . $controllers);
        if ($rootTypeMapperFactory !== null) {
            $factory->addRootTypeMapperFactory($rootTypeMapperFactory);
        }

        return $factory->createSchema();
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    private function execute(Schema $schema, string $query, array $variables = []): array
    {
        return GraphQL::executeQuery($schema, $query, contextValue: new Context(), variableValues: $variables)
            ->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data'];
    }
}
