<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class Foal extends Horse
{
    public function __construct()
    {
        parent::__construct();
    }
}
