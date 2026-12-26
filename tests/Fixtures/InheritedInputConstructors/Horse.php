<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
