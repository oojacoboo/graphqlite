<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Replaces a property with a private one that a magic setter writes. */
#[Input]
class Snake extends Animal
{
    #[Field(name: 'tag')]
    #[Logged]
    private string $ring = 'none';

    /** @param array<int, string> $arguments */
    public function __call(string $name, array $arguments): void
    {
        $this->ring = $arguments[0];
        $this->tag = $name . ' ' . $arguments[0];
    }
}
