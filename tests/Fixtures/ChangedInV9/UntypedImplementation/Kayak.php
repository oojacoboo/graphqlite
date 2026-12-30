<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\UntypedImplementation;

final class Kayak implements Boat
{
    public function name(): string
    {
        return 'kayak';
    }
}
