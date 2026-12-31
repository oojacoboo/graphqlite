<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Middlewares;

use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Middlewares\AccessResolver;

final class AccessResolverTest extends TestCase
{
    /** A middleware added after the access checks wraps this resolver, so that a field does not ask it for the refusal */
    public function testChecksTheCallerWhenCalledAsAResolver(): void
    {
        $this->assertSame('hidden', $this->createResolver(new Logged())(null, 'Dune'));
        $this->assertSame('Dune', $this->createResolver(null)(null, 'Dune'));
    }

    private function createResolver(Logged|null $refusal): AccessResolver
    {
        return new AccessResolver(
            static fn (): Logged|null => $refusal,
            static fn (Logged|Right $refusal): string => 'hidden',
            static fn (object|null $source, string $title): string => $title,
        );
    }
}
