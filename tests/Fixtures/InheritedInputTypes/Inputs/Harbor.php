<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs;

use TheCodingMachine\GraphQLite\Annotations\Input;

/** Takes the field of its parent in its constructor. */
#[Input]
class Harbor extends Town
{
    public function __construct(string $name)
    {
        $this->name = 'constructed with ' . $name;
    }
}
