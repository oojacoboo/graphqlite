<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Input;

/** Has a magic setter, which a public property never reaches. */
#[Input]
class Hatchling extends Turtle
{
    /** @param array<int, string> $arguments */
    public function __call(string $name, array $arguments): void
    {
    }
}
