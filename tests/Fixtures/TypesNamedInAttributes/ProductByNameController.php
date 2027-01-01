<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

class ProductByNameController
{
    #[Query]
    public function named(#[UseInputType(inputType: 'ProductInput')] mixed $product): string
    {
        return 'named';
    }
}
