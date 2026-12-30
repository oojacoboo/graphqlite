<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use ArrayIterator;
use IteratorAggregate;

/** @implements IteratorAggregate<int, ItemInput> */
final class InputList implements IteratorAggregate
{
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator([]);
    }
}
