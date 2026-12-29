<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Implementations;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\Failure;

class NovelController
{
    #[Query]
    public function novel(): Novel
    {
        return new Novel();
    }

    #[Query]
    #[Right([new Failure('Right'), 'SEE_SALES'][1])]
    public function sales(): int
    {
        return 1;
    }
}
