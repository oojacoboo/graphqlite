<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Right;

/** A guarded field that hydrates a property */
#[Input]
final class OrderInput
{
    #[Field]
    #[Right('READ')]
    public ProductReference $product;
}
