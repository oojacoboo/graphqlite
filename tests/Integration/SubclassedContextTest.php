<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Context\Context;

use function array_map;
use function escapeshellarg;
use function exec;
use function implode;

use const PHP_BINARY;

/** A context that extends Context stops the request; its reset() is never called, so it would keep the user of an earlier one */
final class SubclassedContextTest extends TestCase
{
    public function testAContextThatExtendsContextIsAFatalError(): void
    {
        // PHP cannot recover from the error, so it runs in its own process
        $command = [PHP_BINARY, '-d', 'display_errors=1', __DIR__ . '/../Fixtures/subclassed-context/request.php'];
        exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>&1', $output, $exitCode);
        $output = implode("\n", $output);

        $this->assertStringContainsString('Class TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedContext\AppContext cannot extend final class ' . Context::class, $output);
        $this->assertStringNotContainsString('Ada', $output);
        $this->assertSame(255, $exitCode);
    }
}
