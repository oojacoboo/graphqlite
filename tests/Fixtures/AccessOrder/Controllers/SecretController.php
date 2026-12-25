<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder\Controllers;

use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder\Models\LoggedInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder\Models\RightInput;

class SecretController
{
    #[Query]
    public function open(): string
    {
        return 'open';
    }

    #[Query]
    #[Logged]
    #[Security('false')]
    public function loggedSecret(): string
    {
        return 'secret';
    }

    #[Query]
    #[Right('NO_ACCESS')]
    #[Security('false')]
    public function rightSecret(): string
    {
        return 'secret';
    }

    #[Query]
    #[Logged]
    #[Security('false', failWith: 'security')]
    #[FailWith('logged')]
    public function secretWithFallbacks(): string
    {
        return 'secret';
    }

    #[Query]
    public function setLoggedSecret(LoggedInput $input): string
    {
        return $input->secret;
    }

    #[Query]
    public function setRightSecret(RightInput $input): string
    {
        return $input->secret;
    }
}
