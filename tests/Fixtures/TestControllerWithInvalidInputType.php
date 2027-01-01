<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Query;
use Throwable;

class TestControllerWithInvalidInputType
{
    #[Query]
    public function test(Throwable $foo): string
    {
        return 'foo';
    }
}
