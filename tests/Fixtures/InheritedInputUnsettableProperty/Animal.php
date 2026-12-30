<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputUnsettableProperty;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

/** The test declares the classes below it, which PHP before 8.4 can't compile. */
#[Input]
class Animal
{
    public string $noise = 'none';

    #[Field(name: 'sound')]
    public function setNoise(string $sound = 'none'): void
    {
        $this->noise = $sound;
    }
}
