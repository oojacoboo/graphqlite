<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\GraphQL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;

/** A resolver gets a #[OneOf] input with exactly one field set, whichever way the client sent it. */
final class OneOfInputTest extends TestCase
{
    private function buildSchema(): Schema
    {
        $factory = new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer()));
        $factory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\OneOfInputs');

        return $factory->createSchema();
    }

    #[DataProvider('variableInLiteralProvider')]
    public function testVariableInLiteralMustSetTheField(string $query, string $type, string $field, string $expected): void
    {
        $schema = $this->buildSchema();
        $exactlyOne = "OneOf input object '" . $type . "' must specify exactly one field.";
        $notNull = "OneOf input object '" . $type . "' field '" . $field . "' must be non-null.";

        foreach ([[[], $exactlyOne], [['value' => null], $notNull]] as [$variables, $message]) {
            $result = GraphQL::executeQuery($schema, $query, variableValues: $variables)->toArray();
            $this->assertCount(1, $result['errors'] ?? []);
            $this->assertSame($message, $result['errors'][0]['message']);
            $this->assertNull($result['data'] ?? null);
        }

        $result = GraphQL::executeQuery($schema, $query, variableValues: ['value' => 'ABC-123'])->toArray();
        $this->assertSame(['data' => ['found' => $expected]], $result);
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function variableInLiteralProvider(): iterable
    {
        yield 'class input' => [
            'query($value: String) { found: product(lookup: { sku: $value }) }',
            'ProductLookupInput',
            'sku',
            'ABC-123',
        ];

        yield 'factory input' => [
            'query($value: String) { found: book(book: { isbn: $value }) }',
            'BookReferenceInput',
            'isbn',
            'ABC-123',
        ];

        yield 'nested in another OneOf input' => [
            'query($value: String) { found: order(lookup: { product: { sku: $value } }) }',
            'ProductLookupInput',
            'sku',
            'order of ABC-123',
        ];

        yield 'one in a list' => [
            'query($value: String) { found: products(lookups: [{ id: 42 }, { sku: $value }]) }',
            'ProductLookupInput',
            'sku',
            'id 42, ABC-123',
        ];
    }

    public function testWholeNestedInputAsVariableMustBeSet(): void
    {
        $schema = $this->buildSchema();
        $query = 'query($product: ProductLookupInput) { order(lookup: { product: $product }) }';

        $result = GraphQL::executeQuery($schema, $query)->toArray();
        $this->assertSame("OneOf input object 'OrderLookupInput' must specify exactly one field.", $result['errors'][0]['message'] ?? null);

        $result = GraphQL::executeQuery($schema, $query, variableValues: ['product' => ['sku' => 'ABC-123']])->toArray();
        $this->assertSame(['data' => ['order' => 'order of ABC-123']], $result);
    }

    public function testInputOfAFactoryWithOptionalParametersMustBeSent(): void
    {
        $schema = $this->buildSchema();
        $schema->assertValid();

        $query = 'query($book: BookReferenceInput) { book(book: $book) }';
        foreach (['{ book }', $query] as $omitting) {
            $result = GraphQL::executeQuery($schema, $omitting)->toArray();
            $this->assertCount(1, $result['errors'] ?? []);
            $this->assertSame("OneOf input object 'BookReferenceInput' must specify exactly one field.", $result['errors'][0]['message']);
        }

        // The argument is nullable, so a client can declare a nullable variable for it.
        $result = GraphQL::executeQuery($schema, $query, variableValues: ['book' => ['isbn' => 'ABC-123']])->toArray();
        $this->assertSame(['data' => ['book' => 'ABC-123']], $result);
    }
}
