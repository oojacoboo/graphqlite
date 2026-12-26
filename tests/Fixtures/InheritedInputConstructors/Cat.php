<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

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
