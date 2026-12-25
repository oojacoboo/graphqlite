<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\IterableClass;

use ArrayIterator;
use IteratorAggregate;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** @implements IteratorAggregate<int, Item> */
#[Type]
class Feed implements IteratorAggregate
{
    #[Field]
    public string $title = 'feed';

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator([new Item()]);
    }
}
