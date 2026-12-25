<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** The recommended form, and a class attribute that its author reads. */
#[Type]
#[RequiresLogin]
class Receipt
{
    #[Field]
    #[Logged]
    public int $total = 10;
}
