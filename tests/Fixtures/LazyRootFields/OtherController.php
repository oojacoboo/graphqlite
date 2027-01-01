<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields;

use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Subscription;

class OtherController
{
    #[Query]
    public function other(): string
    {
        return 'other';
    }

    #[Mutation]
    public function doOther(): string
    {
        return 'doOther';
    }

    #[Subscription(outputType: 'String')]
    public function onOther(): void
    {
    }
}
