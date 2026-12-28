<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\ClassTree;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class SavingsAccount extends Account
{
    #[Field]
    #[Logged]
    public function getBalance(): string
    {
        return 'guarded';
    }
}
