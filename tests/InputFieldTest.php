<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Error\Error;
use GraphQL\GraphQL;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Throwable;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields\BookController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields\BookInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields\Publisher;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields\ShelfInput;

use function array_keys;
use function array_map;
use function implode;

final class InputFieldTest extends TestCase
{
    public function testPrintedInputType(): void
    {
        $type = $this->createSchema()->getType('BookInput');

        $this->assertNotNull($type);
        $this->assertSame(
            <<<'GRAPHQL'
            input BookInput {
              ""
              property: String!

              ""
              propertyWithDefault: String! = "property"

              "- May be omitted; null is accepted."
              omittableProperty: String

              ""
              promoted: String!

              "- May be omitted; null is accepted."
              omittablePromoted: String

              ""
              promotedWithDefault: String! = "promoted"

              ""
              setter: String!

              ""
              setterWithDefault: String

              "- May be omitted; null is accepted."
              omittableSetter: String
            }
            GRAPHQL,
            SchemaPrinter::printType($type),
        );
    }

    public function testAMissingArgumentOfANestedFactory(): void
    {
        $failure = $this->execute('{ find(shelf: {publisher: {}}) }');

        $this->assertInstanceOf(MissingArgumentException::class, $failure);
        $this->assertSame(
            "Expected argument 'city' was not provided in GraphQL input type 'PublisherInput' used in factory '" . Publisher::class . "::create()'"
                . " in GraphQL query/mutation/field 'publisher' used in method '" . ShelfInput::class . "::__construct(\$publisher)'"
                . " in GraphQL query/mutation/field 'find' used in method '" . BookController::class . "::find()'",
            $failure->getMessage(),
        );
    }

    /** The parameter still looks for the old name in the input */
    #[DataProvider('provideFields')]
    public function testAFieldRenamedByAMiddlewareMissesItsArgument(string $name, string $location): void
    {
        $values = ['property' => '"P"', 'promoted' => '"C"', 'setter' => '"S"'];
        $values['renamed'] = $values[$name];
        unset($values[$name]);
        $input = implode(', ', array_map(static fn (string $key, string $value): string => $key . ': ' . $value, array_keys($values), $values));
        $middleware = new class ($name) implements InputFieldMiddlewareInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
            {
                return $field->getName() === $this->name ? $field->withName('renamed') : $field;
            }
        };

        $failure = $this->execute('{ describe(book: {' . $input . '}) }', $middleware);

        $this->assertInstanceOf(MissingArgumentException::class, $failure);
        $this->assertSame(
            "Expected argument '" . $name . "' was not provided in GraphQL query/mutation/field 'renamed' used in method '" . BookInput::class . $location . "'"
                . " in GraphQL query/mutation/field 'describe' used in method '" . BookController::class . "::describe()'",
            $failure->getMessage(),
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideFields(): iterable
    {
        yield 'promoted constructor property' => ['promoted', '::__construct($promoted)'];
        yield 'property' => ['property', '::property'];
        yield 'setter' => ['setter', '::setSetter()'];
    }

    private function execute(string $query, InputFieldMiddlewareInterface|null $middleware = null): Throwable|null
    {
        $result = GraphQL::executeQuery($this->createSchema($middleware), $query, null, new stdClass());
        $this->assertCount(1, $result->errors);
        $this->assertInstanceOf(Error::class, $result->errors[0]);

        return $result->errors[0]->getPrevious();
    }

    private function createSchema(InputFieldMiddlewareInterface|null $middleware = null): Schema
    {
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->prodMode()
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields');
        if ($middleware !== null) {
            $factory->addInputFieldMiddleware($middleware);
        }

        return $factory->createSchema();
    }
}
