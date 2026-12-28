<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice;

use TheCodingMachine\GraphQLite\Attributes\Query;

class LampController
{
    #[Query]
    public function lamp(): Lamp
    {
        return new Lamp();
    }
}
