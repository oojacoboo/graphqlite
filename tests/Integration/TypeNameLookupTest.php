<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FailedResolvingInputType;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\NoteFieldDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\BookInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\BookPageInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\BooksByNameController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\Colour;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\ColourByNameController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\Order;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\OrderByNameController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\OrderInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\PlainController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\Product;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\ProductByNameController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\ProductInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\Size;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\SizeByNameController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\SizeController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\StatusByNameController;
use Throwable;

/** A name that a mistake in the application keeps from being mapped is unknown to a client, and refused for the application. */
final class TypeNameLookupTest extends TestCase
{
    private const TYPES = [
        Order\Status::class,
        Product\Status::class,
        Size::class,
        Colour::class,
        BookPageInput::class,
        BookInput::class,
        OrderInput::class,
        ProductInput::class,
    ];

    /** @param class-string ...$controllers */
    private function createSchema(string ...$controllers): Schema
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes')
            ->setFinder(new StaticClassFinder([...$controllers, ...self::TYPES]))
            ->createSchema();
    }

    #[TestWith(['Status'])]
    #[TestWith(['Size'])]
    #[TestWith(['Colour'])]
    #[TestWith(['OrderInput'])]
    #[TestWith(['ProductInput'])]
    #[TestWith(['PorpaginasResult_BookInput'])]
    #[TestWith(['PorpaginasResult_OrderInput'])]
    #[TestWith(['PorpaginasResult_ProductInput'])]
    #[TestWith(['PorpaginasResult_Book'])]
    #[TestWith(['Missing'])]
    public function testUnknownToAClient(string $name): void
    {
        $schema = $this->createSchema(PlainController::class);

        foreach (['query ($value: ' . $name . ') { title }', '{ ... on ' . $name . ' { title } }'] as $query) {
            $this->assertSame(
                ['errors' => [['message' => 'Unknown type "' . $name . '"']]],
                GraphQL::executeQuery($schema, $query)->toArray(),
            );
        }

        $result = GraphQL::executeQuery($schema, '{ title __type(name: "' . $name . '") { name } }')->toArray();
        $this->assertSame(['title' => 'title', '__type' => null], $result['data']);
        $this->assertSame('Unknown type "' . $name . '"', $result['errors'][0]['message']);
    }

    public function testUnknownToAClientWhenAFieldUsesTheClass(): void
    {
        $schema = $this->createSchema(PlainController::class, SizeController::class);

        $this->assertSame(
            ['errors' => [['message' => 'Unknown type "Size"']]],
            GraphQL::executeQuery($schema, 'query ($size: Size) { title }')->toArray(),
        );

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('cannot map enum "' . Size::class . '": none of its cases has #[EnumValue].');
        $schema->assertValid();
    }

    /** @return iterable<string, array{class-string, class-string<Throwable>, string}> */
    public static function namedInAnAttributeProvider(): iterable
    {
        yield 'two enums under one name' => [
            StatusByNameController::class,
            DuplicateMappingException::class,
            "The type 'Status' is created by 2 different classes: '" . Order\Status::class . "' and '" . Product\Status::class . "'",
        ];
        yield 'enum without a value' => [
            SizeByNameController::class,
            CannotMapTypeException::class,
            'cannot map enum "' . Size::class . '": none of its cases has #[EnumValue].',
        ];
        yield 'enum with a directive for fields' => [
            ColourByNameController::class,
            InvalidDirectiveException::class,
            'Directive "' . NoteFieldDirective::class . '" cannot be used on ENUM',
        ];
        yield 'abstract input class' => [
            OrderByNameController::class,
            FailedResolvingInputType::class,
            "Class '" . OrderInput::class . "' annotated with #[Input] must be instantiable.",
        ];
        yield 'input class with a directive for fields' => [
            ProductByNameController::class,
            InvalidDirectiveException::class,
            'Directive "' . NoteFieldDirective::class . '" cannot be used on INPUT_OBJECT',
        ];
        yield 'result of an input type' => [BooksByNameController::class, CannotMapTypeException::class, 'type "BookInput" must be an output type.'];
    }

    /**
     * @param class-string $controller
     * @param class-string<Throwable> $exception
     */
    #[DataProvider('namedInAnAttributeProvider')]
    public function testRefusedWhenAnAttributeNamesTheType(string $controller, string $exception, string $message): void
    {
        $schema = $this->createSchema($controller);

        $this->expectException($exception);
        $this->expectExceptionMessage($message);
        $schema->assertValid();
    }
}
