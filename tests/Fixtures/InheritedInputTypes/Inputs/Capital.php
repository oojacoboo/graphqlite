<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class Capital extends City
{
    public function __construct(string $name = 'default')
    {
        $this->name = 'constructed with ' . $name;
    }
}
