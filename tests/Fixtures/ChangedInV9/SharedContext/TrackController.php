<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\SharedContext;

use TheCodingMachine\GraphQLite\Annotations\Query;

class TrackController
{
    #[Query]
    public function track(): Track
    {
        return new Track();
    }
}
