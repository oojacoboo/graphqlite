<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Mappers\Root;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Language\Parser;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Validator\DocumentValidator;
use GraphQL\Validator\Rules\QueryComplexity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\PorpaginasMissingParameterException;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Names\OwnPage;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Names\PageController as OwnPageController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Names\WordExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Refused\NestedController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Refused\ResultController as RefusedResultController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\Item;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\ItemPage;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\LabelInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\Named;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\PageController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\ResultController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results\Tag;
use Throwable;

use function preg_quote;

final class PorpaginasTypeMapperTest extends TestCase
{
    private const RESULTS = [ResultController::class, Item::class, Named::class, Tag::class];

    /** @param list<class-string> $classes */
    private function createSchema(array $classes): Schema
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas')
            ->setFinder(new StaticClassFinder($classes))
            ->createSchema();
    }

    /** @return array<string, mixed> */
    private function query(Schema $schema, string $query): array
    {
        return GraphQL::executeQuery($schema, $query)->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
    }

    #[TestWith(['items', 'PorpaginasResult_Item!'])]
    #[TestWith(['arrayResult', 'PorpaginasResult_Item!'])]
    #[TestWith(['nullableItems', 'PorpaginasResult_Item'])]
    #[TestWith(['genericItems', '[Item!]!'])]
    #[TestWith(['words', 'PorpaginasResult_String!'])]
    #[TestWith(['named', 'PorpaginasResult_Named!'])]
    public function testPublishedType(string $field, string $type): void
    {
        $schema = $this->createSchema(self::RESULTS);
        $schema->assertValid();

        $this->assertSame($type, $schema->getQueryType()?->getField($field)->getType()->toString());
    }

    public function testResultsAreQueryable(): void
    {
        $data = $this->query($this->createSchema(self::RESULTS), '{
            items { count items(limit: 1) { name } }
            nullableItems { count }
            genericItems { name }
            words { items(limit: 1, offset: 1) }
            named { items { __typename name } }
        }')['data'];

        $this->assertSame([
            'items' => ['count' => 2, 'items' => [['name' => 'item']]],
            'nullableItems' => null,
            'genericItems' => [['name' => 'item']],
            'words' => ['items' => ['two']],
            'named' => ['items' => [['__typename' => 'Tag', 'name' => 'tag']]],
        ], $data);
    }

    #[TestWith(['{ items { items(limit: 10) { name } } }', 21])]
    #[TestWith(['{ items { items(limit: 10, offset: 5) { name } count } }', 22])]
    #[TestWith(['{ words { items(limit: 10) } }', 11])]
    #[TestWith(['{ items { items { name } } }', 3])]
    #[TestWith(['{ items { items(limit: null) { name } } }', 3])]
    #[TestWith(['{ items { items(limit: 0) { name } } }', 3])]
    #[TestWith(['{ items { items(limit: -1) { name } } }', 3])]
    public function testLimitMultipliesTheComplexityOfTheItems(string $query, int $complexity): void
    {
        $rule = new QueryComplexity($complexity);
        $schema = $this->createSchema(self::RESULTS);

        $this->assertSame([], DocumentValidator::validate($schema, Parser::parse($query), [$rule]));
        $this->assertSame($complexity, $rule->getQueryComplexity());
    }

    /** @param list<string> $order */
    #[TestWith([['name', 'field']])]
    #[TestWith([['field', 'name']])]
    public function testOneTypeByNameAndThroughTheField(array $order): void
    {
        $schema = $this->createSchema(self::RESULTS);
        $types = [];
        foreach ($order as $by) {
            $types[$by] = $by === 'name'
                ? $schema->getType('PorpaginasResult_Item')
                : Type::getNullableType($schema->getQueryType()?->getField('items')->getType());
        }

        $this->assertInstanceOf(ObjectType::class, $types['name']);
        $this->assertSame($types['name'], $types['field']);
    }

    public function testMissingItemType(): void
    {
        $this->expectException(PorpaginasMissingParameterException::class);
        $this->expectExceptionMessageMatches('/^' . preg_quote(
            'For return type of ' . RefusedResultController::class . '::items, Result sets implementing Porpaginas need to have a subtype. Please define it using @return annotation. For instance: "@return User[]"',
            '/',
        ) . '$/');
        $this->createSchema([RefusedResultController::class])->assertValid();
    }

    /** @return iterable<string, array{string, class-string<Throwable>, string}> */
    public static function refusedNameProvider(): iterable
    {
        yield 'unknown item type' => ['PorpaginasResult_Missing', TypeNotFoundException::class, 'Missing'];
        yield 'unknown type' => ['Missing', TypeNotFoundException::class, 'Missing'];
        yield 'input type' => ['PorpaginasResult_LabelInput', CannotMapTypeException::class, 'type "LabelInput" must be an output type.'];
    }

    /** @param class-string<Throwable> $exception */
    #[DataProvider('refusedNameProvider')]
    public function testRefusedName(string $name, string $exception, string $message): void
    {
        $schema = $this->createSchema([...self::RESULTS, LabelInput::class]);

        $this->expectException($exception);
        $this->expectExceptionMessage($message);
        $schema->getType($name);
    }

    /** A result class with #[Type] is mapped like any other class */
    public function testResultClassWithATypeOfItsOwn(): void
    {
        $schema = $this->createSchema([PageController::class, ItemPage::class, Item::class]);
        $schema->assertValid();

        $this->assertSame(
            ['page' => ['__typename' => 'ItemPage', 'count' => 1, 'items' => [['name' => 'item']]], 'pageWithArray' => ['__typename' => 'ItemPage']],
            $this->query($schema, '{ page { __typename count items { name } } pageWithArray { __typename } }')['data'],
        );
    }

    /** An application that replaced the generated type may have kept its name */
    public function testTypeOfTheApplicationWithTheNameOfAGeneratedOne(): void
    {
        $schema = $this->createSchema([OwnPageController::class, OwnPage::class, Item::class]);

        $this->assertSame(
            ['page' => ['total' => 1]],
            $this->query($schema, 'fragment total on PorpaginasResult_Item { total } { page { ...total } }')['data'],
        );
    }

    /** @param list<class-string> $controllers In the order their fields are built */
    #[TestWith([[ResultController::class, OwnPageController::class]])]
    #[TestWith([[OwnPageController::class, ResultController::class]])]
    public function testTwoTypesOfOneNameAreRefused(array $controllers): void
    {
        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('PorpaginasResult_Item');
        $this->createSchema([...$controllers, ...self::RESULTS, OwnPage::class])->assertValid();
    }

    /** The type may be built before the extension is found, which must not lose the field without a word */
    public function testExtensionOfAGeneratedTypeIsRefusedAfterItIsBuilt(): void
    {
        $schema = $this->createSchema([...self::RESULTS, WordExtension::class]);
        $this->assertSame(['words' => ['count' => 2]], $this->query($schema, '{ words { count } }')['data']);

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For #[ExtendType(name: "PorpaginasResult_String")] attribute declared in class "' . WordExtension::class . '", the pointed at GraphQL type cannot be extended.');
        $schema->assertValid();
    }

    public function testNestedListIsRefused(): void
    {
        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('The items of a Porpaginas result cannot be of type "[String!]".');
        $this->createSchema([NestedController::class])->assertValid();
    }
}
