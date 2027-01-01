<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Book;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\BookData;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\BookExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Comic;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\ComicData;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Leaflet;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\LeafletController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Magazine;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\MagazineData;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\OpenBookExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Poster;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\PosterController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\PosterData;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\PosterExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Product;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\ProductController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\ProductData;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\PublishedAsMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\SignedPoster;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\StaffOnlyMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\Titled;
use TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement\TitledExtension;

use function strtolower;
use function strtoupper;

/** A field that a middleware leaves out does not bring back the definition it replaces. */
final class HiddenReplacementTest extends TestCase
{
    private const array CLASSES = [
        ProductController::class,
        Titled::class,
        TitledExtension::class,
        Product::class,
        Book::class,
        BookExtension::class,
        Comic::class,
        Magazine::class,
        ProductData::class,
        BookData::class,
        ComicData::class,
        MagazineData::class,
    ];

    /** @param list<class-string> $classes */
    private function createFactory(bool $isStaff, array $classes = self::CLASSES): SchemaFactory
    {
        $middleware = new StaffOnlyMiddleware($isStaff);

        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->prodMode()
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder($classes))
            ->addFieldMiddleware($middleware)
            ->addInputFieldMiddleware($middleware);
    }

    /** @param array<string, mixed> $expectedData */
    private function assertData(array $expectedData, Schema $schema, string $query): void
    {
        $this->assertSame(['data' => $expectedData], GraphQL::executeQuery($schema, $query)->toArray());
    }

    private function assertRefused(string $expectedMessage, Schema $schema, string $query): void
    {
        $result = GraphQL::executeQuery($schema, $query)->toArray();

        $this->assertArrayNotHasKey('data', $result);
        $this->assertStringStartsWith($expectedMessage, $result['errors'][0]['message'] ?? '');
    }

    #[TestWith(['cost'], 'method of the class')]
    #[TestWith(['margin'], 'source field over the one of the parent class')]
    #[TestWith(['shelf'], 'source field over a member of its class')]
    #[TestWith(['title'], 'method over a field of the interface')]
    #[TestWith(['subtitle'], 'extension of the interface')]
    #[TestWith(['isbn'], 'extension over a field of the class')]
    #[TestWith(['price'], 'extension over a field of the parent class')]
    public function testHidesTheFieldOnItsTypeAndTheTypesBelow(string $field): void
    {
        foreach (['book' => 'Book', 'comic' => 'Comic'] as $queryName => $typeName) {
            $schema = $this->createFactory(false)->createSchema();

            $this->assertRefused('Cannot query field "' . $field . '" on type "' . $typeName, $schema, '{ ' . $queryName . ' { ' . $field . ' } }');
            $this->assertFalse($schema->getType($typeName)->hasField($field));
            $this->assertArrayNotHasKey($field, $schema->getType($typeName)->getFields());

            $this->assertTrue($this->createFactory(true)->createSchema()->getType($typeName)->hasField($field));
        }
    }

    public function testStaffGetsTheReplacements(): void
    {
        $data = ['cost' => 'for staff', 'title' => 'for staff', 'subtitle' => 'for staff', 'isbn' => 'for staff', 'price' => 'for staff'];

        $this->assertData(
            ['book' => $data, 'comic' => $data],
            $this->createFactory(true)->createSchema(),
            '{ book { cost title subtitle isbn price } comic { cost title subtitle isbn price } }',
        );
    }

    public function testLeavesTheParentTypeAlone(): void
    {
        $this->assertData(
            ['product' => ['name' => 'open', 'price' => 'open', 'cost' => 'open', 'margin' => 'open']],
            $this->createFactory(false)->createSchema(),
            '{ product { name price cost margin } }',
        );
    }

    public function testObjectServedThroughItsParentTypeHasNoValue(): void
    {
        $this->assertData(
            ['product' => ['name' => 'open']],
            $this->createFactory(false)->createSchema(),
            '{ product(book: true) { name price cost margin } }',
        );
    }

    public function testClassBelowThatDeclaresTheFieldAgainServesItsOwn(): void
    {
        $schema = $this->createFactory(false)->createSchema();

        $this->assertData(['magazine' => ['price' => 'own', 'cost' => 'own', 'stock' => 'open']], $schema, '{ magazine { price cost stock } }');
        $this->assertSame(['name', 'stock', 'price', 'cost'], $schema->getType('Magazine')->getFieldNames());
    }

    #[TestWith(['COST'], 'method of the class')]
    #[TestWith(['MARGIN'], 'source field')]
    #[TestWith(['TITLE'], 'method over a field of the interface')]
    #[TestWith(['ISBN'], 'extension over a field of the class')]
    #[TestWith(['PRICE'], 'extension over a field of the parent class')]
    public function testHidesTheFieldWhenAMiddlewareRenamesFields(string $field): void
    {
        $rename = new class implements FieldMiddlewareInterface {
            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
            {
                return $field->withName(strtoupper($field->getName()));
            }
        };
        $renamedLast = $this->createFactory(false)->addFieldMiddleware($rename)->createSchema();
        $renamedFirst = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder(self::CLASSES))
            ->addFieldMiddleware($rename)
            ->addFieldMiddleware(new StaffOnlyMiddleware(false))
            ->createSchema();

        foreach ([$renamedLast, $renamedFirst] as $schema) {
            foreach (['Book', 'Comic'] as $typeName) {
                $this->assertTrue($schema->getType($typeName)->hasField('STOCK'));
                $this->assertFalse($schema->getType($typeName)->hasField($field));
                $this->assertFalse($schema->getType($typeName)->hasField(strtolower($field)));
            }
        }
    }

    public function testHidesTheFieldOfATypeBuiltByHand(): void
    {
        $open = ['type' => Type::string(), 'resolve' => static fn (): string => 'open'];
        $schema = $this->createFactory(false, [ProductController::class, Product::class, BookExtension::class, Comic::class])
            ->addTypeMapper(new StaticTypeMapper([
                Book::class => new ObjectType(['name' => 'Book', 'fields' => ['isbn' => $open, 'price' => static fn (): array => $open, 'pages' => static fn (): array => $open]]),
            ]))
            ->createSchema();

        $this->assertSame(['pages'], $schema->getType('Book')->getFieldNames());
        $this->assertFalse($schema->getType('Comic')->hasField('isbn'));
        $this->assertFalse($schema->getType('Comic')->hasField('price'));
    }

    /** Whoever the schema is for, or only some would see the error */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testFieldThatTwoExtensionsAddIsRefusedWhenOneOfThemHidesIt(bool $isStaff): void
    {
        $schema = $this->createFactory($isStaff, [...self::CLASSES, OpenBookExtension::class])->createSchema();

        $this->expectException(DuplicateMappingException::class);
        $this->expectExceptionMessage("The field 'isbn' is added to the type 'Book' twice: by class '" . BookExtension::class . "' and by class '" . OpenBookExtension::class . "'.");
        GraphQL::executeQuery($schema, '{ book { isbn } }');
    }

    #[TestWith(['price'], 'setter')]
    #[TestWith(['stock'], 'setter over a property')]
    public function testHidesTheInputFieldOnItsInputAndTheInputsBelow(string $field): void
    {
        $schema = $this->createFactory(false)->createSchema();

        foreach (['saveBook' => 'BookDataInput', 'saveComic' => 'ComicDataInput'] as $queryName => $typeName) {
            $query = '{ ' . $queryName . '(data: {' . $field . ': "open"}) }';

            $this->assertRefused('Field "' . $field . '" is not defined by type "' . $typeName . '"', $schema, $query);
            $this->assertArrayNotHasKey($field, $schema->getType($typeName)->getFields());

            $data = GraphQL::executeQuery($this->createFactory(true)->createSchema(), $query)->toArray()['data'] ?? [];
            $this->assertStringContainsString('staff open', $data[$queryName] ?? '');
        }
    }

    public function testOtherInputFieldsStay(): void
    {
        $schema = $this->createFactory(false)->createSchema();

        $this->assertData(['saveProduct' => 'open, open'], $schema, '{ saveProduct(data: {price: "open", stock: "open"}) }');
        $this->assertData(['saveComic' => 'none, none'], $schema, '{ saveComic(data: {name: "open"}) }');
        $this->assertData(['saveMagazine' => 'own open, none'], $schema, '{ saveMagazine(data: {price: "open"}) }');
    }

    /** Two members of one name are refused, unless a middleware leaves one of them out */
    public function testHiddenMemberHidesTheOneOfAParentClassWithoutAType(): void
    {
        $schema = $this->createFactory(false, [LeafletController::class, Leaflet::class])->createSchema();

        $this->assertSame(['text', 'variant'], $schema->getType('Leaflet')->getFieldNames());
        $this->assertData(['leaflet' => ['variant' => 'open']], $schema, '{ leaflet { variant } }');
    }

    #[TestWith([true], 'renamed first')]
    #[TestWith([false], 'hidden first')]
    public function testFieldThatAMiddlewareGivesTheNameOfAHiddenOneStays(bool $isRenamedFirst): void
    {
        $middlewares = [new PublishedAsMiddleware(), new StaffOnlyMiddleware(false)];
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->prodMode()
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder([PosterController::class, Poster::class, SignedPoster::class, PosterExtension::class, ProductData::class, PosterData::class]));
        foreach ($isRenamedFirst ? $middlewares : [$middlewares[1], $middlewares[0]] as $middleware) {
            $factory->addFieldMiddleware($middleware)->addInputFieldMiddleware($middleware);
        }

        $schema = $factory->createSchema();

        $this->assertData(
            [
                'poster' => ['price' => 'renamed', 'author' => 'renamed', 'stock' => 'renamed'],
                'signedPoster' => ['price' => 'renamed below', 'author' => 'renamed', 'stock' => 'renamed'],
            ],
            $schema,
            '{ poster { price author stock } signedPoster { price author stock } }',
        );
        $this->assertData(['savePoster' => 'renamed'], $schema, '{ savePoster(data: {price: "open"}) }');

        // A middleware that hides a field cannot know the name that a later one would give it
        $this->assertSame(! $isRenamedFirst, $schema->getType('Poster')->hasField('format'));
    }
}
