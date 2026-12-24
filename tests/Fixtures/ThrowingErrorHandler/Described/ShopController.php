<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Described;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ShopController
{
    #[Query]
    public function shop(): Shop
    {
        return new Shop();
    }
}
