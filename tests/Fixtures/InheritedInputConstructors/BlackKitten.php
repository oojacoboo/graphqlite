<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Input;

#[Input]
class BlackKitten extends Cat
{
    public function __construct()
    {
        parent::__construct('black');
    }
}
