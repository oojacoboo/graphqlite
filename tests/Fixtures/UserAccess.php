<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use stdClass;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;

/** An anonymous user has no right, a logged-in one has them all. */
final class UserAccess implements AuthenticationServiceInterface, AuthorizationServiceInterface
{
    public function __construct(private readonly bool $isLogged)
    {
    }

    public function isLogged(): bool
    {
        return $this->isLogged;
    }

    public function getUser(): object|null
    {
        return $this->isLogged ? new stdClass() : null;
    }

    public function isAllowed(string $right, mixed $subject = null): bool
    {
        return $this->isLogged;
    }
}
