<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputParent;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

/** Has an input type only. */
#[Input]
class Account
{
    #[Field]
    public string $name = 'Savings';
}
