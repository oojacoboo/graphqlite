<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Decorated;

use TheCodingMachine\GraphQLite\Attributes\Decorate;
use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\Failure;

class OrderFactory
{
    #[Factory]
    public function createOrder(string $title): Order
    {
        return new Order([$title]);
    }

    /** Fails once while the fields of the input type are built. */
    #[Decorate(inputTypeName: 'OrderInput')]
    public function addNote(Order $order, #[UseInputType([new Failure('UseInputType'), 'String!'][1])]
    string $note,): Order
    {
        return new Order([...$order->lines, $note]);
    }
}
