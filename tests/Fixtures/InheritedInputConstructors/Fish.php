<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** Replaces a property with a private one that nothing can write. */
#[Input]
class Fish extends Animal
{
    #[Field(name: 'tag')]
    #[Logged]
    private string $ring = 'none';
}
