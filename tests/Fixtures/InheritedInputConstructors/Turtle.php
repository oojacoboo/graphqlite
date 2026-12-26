<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Replaces a property with a public one that can't be written from outside. */
#[Input]
class Turtle extends Animal
{
    #[Field(name: 'tag')]
    #[Logged]
    public readonly string $ring;
}
