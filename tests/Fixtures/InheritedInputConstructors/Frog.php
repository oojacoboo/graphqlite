<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Replaces a property with a private one that a setter writes. */
#[Input]
class Frog extends Animal
{
    #[Field(name: 'tag')]
    #[Logged]
    private string $ring = 'none';

    public function setRing(string $ring): void
    {
        $this->ring = $ring;
        $this->tag = 'set ' . $ring;
    }
}
