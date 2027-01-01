<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\GuardedArguments;

use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

/** Queries whose argument is optional in the schema and not in PHP */
final class OrderController
{
    #[Query]
    public function open(#[UseInputType(inputType: 'String')] string $reference): string
    {
        return $reference;
    }

    #[Query]
    #[Logged]
    public function logged(#[UseInputType(inputType: 'String')] string $reference): string
    {
        return $reference;
    }

    #[Query]
    #[Right('READ')]
    public function right(#[UseInputType(inputType: 'String')] string $reference): string
    {
        return $reference;
    }

    #[Query]
    #[Security('is_logged()')]
    public function security(#[UseInputType(inputType: 'String')] string $reference): string
    {
        return $reference;
    }

    #[Query]
    public function describe(Order $order): string
    {
        return 'order';
    }
}
