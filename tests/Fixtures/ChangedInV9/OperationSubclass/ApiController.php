<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass;

use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiMutation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;

/** Not in the schema, because no method has one of the attributes themselves. */
class ApiController
{
    #[Broken]
    public function helper(): void
    {
    }

    #[ApiMutation]
    public function dropSecret(): bool
    {
        return true;
    }
}
