<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Server\PersistedQuery;

use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\Parser;
use GraphQL\Server\OperationParams;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Server\PersistedQuery\CopyingPersistedQueryLoader;

final class CopyingPersistedQueryLoaderTest extends TestCase
{
    public function testEachCallReturnsACopyOfTheDocument(): void
    {
        $document = Parser::parse('{ books { title } }');
        $loader = new CopyingPersistedQueryLoader(static fn (string $queryId): DocumentNode => $document);

        $first = $loader('books', OperationParams::create([]));
        $second = $loader('books', OperationParams::create([]));

        $this->assertEquals($document, $first);
        $this->assertNotSame($document->definitions[0], $first->definitions[0]);
        $this->assertNotSame($first->definitions[0], $second->definitions[0]);
    }

    public function testAQueryStringIsReturnedAsItIs(): void
    {
        $loader = new CopyingPersistedQueryLoader(static fn (string $queryId): string => '{ ' . $queryId . ' }');

        $this->assertSame('{ books }', $loader('books', OperationParams::create([])));
    }
}
