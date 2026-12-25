<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Implementations;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\FailingRight;

class NovelController
{
    #[Query]
    public function novel(): Novel
    {
        return new Novel();
    }

    #[Query]
    #[FailingRight('SEE_SALES')]
    public function sales(): int
    {
        return 1;
    }
}
