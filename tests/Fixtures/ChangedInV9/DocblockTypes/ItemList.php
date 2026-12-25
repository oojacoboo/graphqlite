<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use ArrayIterator;
use IteratorAggregate;

/**
 * Iterable, without a type.
 *
 * @implements IteratorAggregate<int, Item>
 */
final class ItemList implements IteratorAggregate
{
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator([new Item()]);
    }
}
