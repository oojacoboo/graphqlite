<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use ArrayIterator;
use IteratorAggregate;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** @implements IteratorAggregate<int, Item> */
#[Type]
class Album implements IteratorAggregate
{
    #[Field]
    public string $title = 'album';

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator([new Item()]);
    }
}
