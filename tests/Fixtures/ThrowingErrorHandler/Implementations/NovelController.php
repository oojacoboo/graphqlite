<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Implementations;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Right;

class NovelController
{
    #[Query]
    public function novel(): Novel
    {
        return new Novel();
    }

    #[Query]
    #[Right(['name' => 'SEE_SALES'])]
    public function sales(): int
    {
        return 1;
    }
}
