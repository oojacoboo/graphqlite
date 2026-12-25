<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiQuery;

/** Has a plain attribute next to a subclass of one. */
class MixedController
{
    #[Query]
    public function plain(): string
    {
        return 'plain';
    }

    #[ApiQuery]
    public function extended(): string
    {
        return 'extended';
    }
}
