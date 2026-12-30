<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Input;

/** Takes the parameter of the parent constructor with another type. */
#[Input]
class StripedKitten extends Cat
{
    public function __construct(string|null $color = null)
    {
        parent::__construct($color ?? 'striped');
    }
}
