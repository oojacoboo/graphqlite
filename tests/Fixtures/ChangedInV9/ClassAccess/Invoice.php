<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ClassAccess;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\AdminOnly;

#[Type]
#[Logged]
#[AdminOnly]
class Invoice
{
    #[Field]
    public int $total = 10;
}
