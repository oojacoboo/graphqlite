<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** Replaces a setter with a promoted property. */
#[Input]
class Cat extends Animal
{
    public function __construct(
        #[Field]
        #[Logged]
        public string $color = 'none',
    )
    {
    }
}
