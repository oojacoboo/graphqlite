<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice;

use TheCodingMachine\GraphQLite\Annotations\Query;

class LampController
{
    #[Query]
    public function lamp(): Lamp
    {
        return new Lamp();
    }
}
