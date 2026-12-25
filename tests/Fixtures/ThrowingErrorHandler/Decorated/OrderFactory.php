<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Decorated;

use TheCodingMachine\GraphQLite\Annotations\Decorate;
use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\FailingUseInputType;

class OrderFactory
{
    #[Factory]
    public function createOrder(string $title): Order
    {
        return new Order([$title]);
    }

    /** Fails once while the fields of the input type are built. */
    #[Decorate(inputTypeName: 'OrderInput')]
    public function addNote(Order $order, #[FailingUseInputType('String!')]
    string $note,): Order
    {
        return new Order([...$order->lines, $note]);
    }
}
