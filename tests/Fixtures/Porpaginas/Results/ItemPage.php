<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results;

use Porpaginas\Arrays\ArrayPage;
use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;
use Traversable;

/**
 * Has a type of its own, which wins over the generated one.
 *
 * @implements Result<Item>
 */
#[Type]
class ItemPage implements Result
{
    /** @return Item[] */
    #[Field]
    public function getItems(): array
    {
        return [new Item()];
    }

    #[Field]
    public function count(): int
    {
        return 1;
    }

    public function take($offset, $limit): ArrayPage
    {
        return new ArrayPage($this->getItems(), $offset, $limit, 1);
    }

    public function getIterator(): Traversable
    {
        yield from $this->getItems();
    }
}
