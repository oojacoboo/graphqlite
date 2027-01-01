<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields;

use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Subscription;

class PlainController
{
    #[Query]
    public function plain(): string
    {
        return 'plain';
    }

    #[Query(name: 'named')]
    public function anotherQuery(): string
    {
        return 'named';
    }

    #[Mutation]
    public function doPlain(): string
    {
        return 'doPlain';
    }

    #[Subscription(outputType: 'String')]
    public function onPlain(): void
    {
    }
}
