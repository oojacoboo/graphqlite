<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** Replaces a property with a setter that has no default. */
#[Input]
class Dog extends Animal
{
    #[Field]
    #[Logged]
    public function setSound(string $sound): void
    {
        $this->sound = 'set ' . $sound;
    }
}
