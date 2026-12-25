<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\StripFieldPrefixes;

use TheCodingMachine\GraphQLite\Attributes\Query;

class ProductController
{
    #[Query]
    public function product(): Product
    {
        return new Product('Widget', true);
    }
}
