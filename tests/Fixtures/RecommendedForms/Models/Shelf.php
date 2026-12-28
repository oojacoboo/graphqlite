<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * An iterable class without a type of its own.
 *
 * @template T of object
 * @implements IteratorAggregate<int, T>
 */
class Shelf implements IteratorAggregate
{
    /** @param list<T> $items */
    public function __construct(private readonly array $items)
    {
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
