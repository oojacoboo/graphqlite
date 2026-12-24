<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Generic, but not iterable. */
#[Type]
final class Page
{
    #[Field]
    public int $number = 1;
}
