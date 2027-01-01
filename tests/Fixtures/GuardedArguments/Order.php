<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\GuardedArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[Input]
final class Order
{
    #[Field]
    #[Logged]
    public function setReference(string $reference, string $prefix): void
    {
    }
}
