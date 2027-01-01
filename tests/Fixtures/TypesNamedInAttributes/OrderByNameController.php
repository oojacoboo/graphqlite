<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

class OrderByNameController
{
    #[Query]
    public function named(#[UseInputType(inputType: 'OrderInput')] mixed $order): string
    {
        return 'named';
    }
}
