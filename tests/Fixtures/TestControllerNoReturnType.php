<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerNoReturnType
{
    #[Query]
    public function test()
    {
        return 'foo';
    }
}
