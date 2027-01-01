<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NonInstantiableInput;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
abstract class AbstractFoo
{
    #[Field]
    public string $foo = 'bar';
}
