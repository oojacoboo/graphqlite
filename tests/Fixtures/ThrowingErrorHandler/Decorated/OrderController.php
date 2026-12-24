<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Decorated;

use TheCodingMachine\GraphQLite\Annotations\Query;

use function implode;

class OrderController
{
    #[Query]
    public function order(Order $order): string
    {
        return implode(', ', $order->lines);
    }
}
