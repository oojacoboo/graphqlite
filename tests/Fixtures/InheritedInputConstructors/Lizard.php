<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Replaces a property with a readonly one, which its constructor takes under another name than the field. */
#[Input]
class Lizard extends Animal
{
    public function __construct(
        #[Field(name: 'tag')]
        #[Logged]
        public readonly string $ring = 'none',
    )
    {
    }
}
