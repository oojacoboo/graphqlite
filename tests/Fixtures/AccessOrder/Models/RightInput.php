<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessOrder\Models;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;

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
