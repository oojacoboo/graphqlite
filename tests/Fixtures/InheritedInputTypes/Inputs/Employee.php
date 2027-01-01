<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

/** Publishes the field of its parent through a setter. */
#[Input]
class Employee extends Person
{
    #[Field]
    public function setName(string $name): void
    {
        $this->name = 'set to ' . $name;
    }
}
