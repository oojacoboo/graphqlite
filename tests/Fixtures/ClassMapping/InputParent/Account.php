<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputParent;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

/** Has an input type only. */
#[Input]
class Account
{
    #[Field]
    public string $name = 'Savings';
}
