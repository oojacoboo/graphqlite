<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Decorated;

use TheCodingMachine\GraphQLite\Attributes\Decorate;
use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

class OrderFactory
{
    #[Factory]
    public function createOrder(string $title): Order
    {
        return new Order([$title]);
    }

    /** Raises a notice while the fields of the input type are built. */
    #[Decorate(inputTypeName: 'OrderInput')]
    public function addNote(Order $order, #[UseInputType(['inputType' => 'String!'])] string $note): Order
    {
        return new Order([...$order->lines, $note]);
    }
}
