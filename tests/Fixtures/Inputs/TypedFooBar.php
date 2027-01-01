<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class TypedFooBar
{
    #[Field]
    public string $foo;

    #[Field]
    public int|null $bar = 10;
}
