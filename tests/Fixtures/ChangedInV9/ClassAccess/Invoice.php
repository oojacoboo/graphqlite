<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ClassAccess;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\AdminOnly;

#[Type]
#[Logged]
#[AdminOnly]
class Invoice
{
    #[Field]
    public int $total = 10;
}
