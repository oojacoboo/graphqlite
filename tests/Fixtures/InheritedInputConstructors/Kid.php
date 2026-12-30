<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Input;

/** Makes the property of the parent class public, so it can be written. */
#[Input]
class Kid extends Goat
{
    public string $ring = 'none';
}
