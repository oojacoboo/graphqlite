<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Replaces a setter with a property that only its constructor can write. */
#[Input]
class Horse extends Animal
{
    public function __construct(
        #[Field]
        #[Logged]
        private string $chip = 'none',
    )
    {
        $this->microchip = $chip;
    }
}
