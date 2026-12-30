<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Input;

#[Input]
class Chick extends Bird
{
    public function __construct(string $tag)
    {
        $this->ring = 'chick ' . $tag;
    }
}
