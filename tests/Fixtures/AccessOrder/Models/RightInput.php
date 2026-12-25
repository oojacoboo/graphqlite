<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;

#[Input]
class RightInput
{
    public string $secret = '';

    #[Field]
    #[Right('NO_ACCESS')]
    #[Security('false')]
    public function setSecret(string $secret): void
    {
        $this->secret = $secret;
    }
}
