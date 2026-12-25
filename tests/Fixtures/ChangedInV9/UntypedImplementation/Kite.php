<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\UntypedImplementation;

final class Kite implements Aircraft
{
    public function name(): string
    {
        return 'kite';
    }
}
