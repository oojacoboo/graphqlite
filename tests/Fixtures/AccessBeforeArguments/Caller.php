<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use stdClass;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;

/** A user who can log out between two requests */
final class Caller implements AuthenticationServiceInterface, AuthorizationServiceInterface
{
    public function __construct(public bool $isLogged, private readonly bool $hasRight)
    {
    }

    public function isLogged(): bool
    {
        if ($this->isLogged) {
            Calls::$names[] = 'logged';
        }

        return $this->isLogged;
    }

    public function getUser(): object|null
    {
        return $this->isLogged ? new stdClass() : null;
    }

    public function isAllowed(string $right, mixed $subject = null): bool
    {
        if ($this->hasRight) {
            Calls::$names[] = 'right';
        }

        return $this->hasRight;
    }
}
