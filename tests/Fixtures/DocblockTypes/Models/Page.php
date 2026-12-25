<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Generic, but not iterable. */
#[Type]
class Page
{
    #[Field]
    public int $number = 1;
}
