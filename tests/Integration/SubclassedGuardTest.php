<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Attributes\Right;

use function array_map;
use function escapeshellarg;
use function exec;
use function implode;

use const PHP_BINARY;

/** A guard that extends a final attribute stops the request; skipping it would publish its field */
final class SubclassedGuardTest extends TestCase
{
    public function testAGuardThatExtendsAnAttributeIsAFatalError(): void
    {
        [$exitCode, $output] = $this->request('{ contractor { salary } }');
        $this->assertStringContainsString('{"data":{"contractor":{"salary":"open salary"}}}', $output);
        $this->assertSame(0, $exitCode);

        [$exitCode, $output] = $this->request('{ employee { salary } }');
        $this->assertStringContainsString('Class TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard\AdminOnly cannot extend final class ' . Right::class, $output);
        $this->assertStringNotContainsString('guarded salary', $output);
        $this->assertSame(255, $exitCode);
    }

    /**
     * PHP cannot recover from the error, so each request runs in its own process
     *
     * @return array{int, string}
     */
    private function request(string $query): array
    {
        $command = [PHP_BINARY, '-d', 'display_errors=1', __DIR__ . '/../Fixtures/subclassed-guard/request.php', $query];
        exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>&1', $output, $exitCode);

        return [$exitCode, implode("\n", $output)];
    }
}
