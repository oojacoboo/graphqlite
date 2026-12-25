<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\IterableClass;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Gives the type of its parent an interface. */
#[Type]
class PagedFeed extends Feed
{
    #[Field]
    public int $page = 2;
}
