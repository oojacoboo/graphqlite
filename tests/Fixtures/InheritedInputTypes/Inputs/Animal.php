<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class Animal
{
    #[Field]
    public string $name;

    #[Field]
    public int $legs;
}
