<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder\Models;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Security;

#[Input]
class LoggedInput
{
    public string $secret = '';

    #[Field]
    #[Logged]
    #[Security('false')]
    public function setSecret(string $secret): void
    {
        $this->secret = $secret;
    }
}
