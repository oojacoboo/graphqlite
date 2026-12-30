<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ClassAccess;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\RequiresLogin;

/** The recommended form, and a class attribute that its author reads. */
#[Type]
#[RequiresLogin]
class Receipt
{
    #[Field]
    #[Logged]
    public int $total = 10;
}
