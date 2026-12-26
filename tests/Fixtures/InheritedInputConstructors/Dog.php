<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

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
