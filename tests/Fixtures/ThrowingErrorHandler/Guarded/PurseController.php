<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Guarded;

use TheCodingMachine\GraphQLite\Annotations\Query;

class PurseController
{
    #[Query]
    public function purse(): Purse
    {
        return new Purse();
    }
}
