<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields;

use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;

class HiddenController
{
    #[Query]
    #[LeaveOut]
    public function secret(): string
    {
        return 'secret';
    }

    #[Mutation]
    #[LeaveOut]
    public function doSecret(): string
    {
        return 'doSecret';
    }
}
