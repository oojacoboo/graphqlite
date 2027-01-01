<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Middlewares;

use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\CallableResolver;
use TheCodingMachine\GraphQLite\Middlewares\AccessResolver;
use TheCodingMachine\GraphQLite\Security\AccessCheck;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;

final class AccessResolverTest extends TestCase
{
    /** A middleware added after the access checks wraps this resolver, so that a field does not ask it for the refusal */
    public function testChecksTheCallerWhenCalledAsAResolver(): void
    {
        $this->assertSame('hidden', $this->createResolver(new Logged())(null, 'Dune'));
        $this->assertSame('Dune', $this->createResolver(null)(null, 'Dune'));
    }

    private function createResolver(Logged|null $logged): AccessResolver
    {
        return new AccessResolver(
            new AccessCheck(new ExpressionLanguage(), new VoidAuthenticationService(), new VoidAuthorizationService(), new CallableResolver(new AutowiringContainer())),
            $logged,
            [],
            new FailWith('hidden'),
            static fn (object|null $source, string $title): string => $title,
        );
    }
}
