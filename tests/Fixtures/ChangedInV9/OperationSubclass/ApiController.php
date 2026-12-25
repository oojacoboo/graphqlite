<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass;

use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiMutation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiQuery;

class ApiController
{
    #[ApiQuery]
    public function secret(): string
    {
        return 'secret';
    }

    #[ApiMutation]
    public function dropSecret(): bool
    {
        return true;
    }
}
