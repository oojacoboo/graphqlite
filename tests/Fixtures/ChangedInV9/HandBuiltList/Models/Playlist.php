<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models;

use ArrayIterator;
use IteratorAggregate;

/** @implements IteratorAggregate<int, Item> */
final class Playlist implements IteratorAggregate
{
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator([new Item()]);
    }
}
