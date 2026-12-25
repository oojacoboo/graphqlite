<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

/** Is not the default input of its class. */
#[Input(name: 'TownInput')]
class Town
{
    #[Field]
    public string $name = 'nowhere';
}
