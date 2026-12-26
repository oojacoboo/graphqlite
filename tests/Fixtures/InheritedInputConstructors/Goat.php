<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** Replaces a property with a protected one that nothing can write. */
#[Input]
class Goat extends Animal
{
    #[Field(name: 'tag')]
    #[Logged]
    protected string $ring = 'none';
}
