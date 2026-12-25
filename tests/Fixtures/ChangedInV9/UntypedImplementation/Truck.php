<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\UntypedImplementation;

final class Truck implements Vehicle
{
    public function wheels(): int
    {
        return 6;
    }
}
