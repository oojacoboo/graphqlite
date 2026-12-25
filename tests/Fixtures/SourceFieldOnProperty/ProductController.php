<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SourceFieldOnProperty;

use TheCodingMachine\GraphQLite\Annotations\Query;

final class ProductController
{
    #[Query]
    public function product(): Product
    {
        return new Product(
            name: 'Chair',
            tags: ['wood', 'new'],
            colors: ['red'],
            note: null,
            title: 'Old chair',
            cost: 9.5,
            sku: 'C-1',
            id: 7,
            madeOn: 'Monday',
            brand: 'Oak',
        );
    }
}
