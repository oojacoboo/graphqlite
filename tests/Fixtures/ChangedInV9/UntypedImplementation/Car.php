<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\UntypedImplementation;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Car implements Vehicle
{
    public function wheels(): int
    {
        return 4;
    }
}
