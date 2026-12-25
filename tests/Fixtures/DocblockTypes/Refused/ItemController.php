<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Refused;

use ArrayObject;
use Closure;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Box;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Catalog;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Feed;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\InputList;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Item;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\ItemInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\ItemList;

/** DocblockTypesTest builds each query alone, because each has a type that is refused. */
final class ItemController
{
    #[Query]
    public function feedOrBoolean(): Feed|bool
    {
        return true;
    }

    #[Query]
    public function feedOrFalse(): Feed|false
    {
        return false;
    }

    /** @return ItemList|Item[]|Feed */
    #[Query]
    public function listOfArrayOrFeed()
    {
        return new ItemList();
    }

    #[Query]
    public function listAlone(): ItemList
    {
        return new ItemList();
    }

    #[Query]
    public function listOrItem(): ItemList|Item
    {
        return new ItemList();
    }

    /** @return iterable|Item */
    #[Query]
    public function iterableOrItem()
    {
        return new Item();
    }

    #[Query]
    public function catalogOrItem(): Catalog|Item
    {
        return new Item();
    }

    /** @return Box<Item> */
    #[Query]
    public function genericBox(): Box
    {
        return new Box();
    }

    #[Query]
    public function closureWithoutDocblock(): Closure
    {
        return static fn (): Item => new Item();
    }

    /** @return Closure(int): Item */
    #[Query]
    public function closureWithParameter(): Closure
    {
        return static fn (int $number): Item => new Item();
    }

    /** @return callable(): Item */
    #[Query]
    public function callable(): callable
    {
        return static fn (): Item => new Item();
    }

    /** @param void $nothing */
    #[Query]
    public function voidInput($nothing): bool
    {
        return true;
    }

    /** @param Closure(): int $closure */
    #[Query]
    public function closureInput($closure): bool
    {
        return true;
    }

    /** @param Closure(): int $closure */
    #[Query]
    public function nativeClosureInput(Closure $closure): bool
    {
        return true;
    }

    /** @param ArrayObject<ItemInput> $items */
    #[Query]
    public function genericInput(ArrayObject $items): bool
    {
        return true;
    }

    #[Query]
    public function listOrItemInput(InputList|ItemInput $list): bool
    {
        return true;
    }

    /** @param InputList|ItemInput[]|int[] $list */
    #[Query]
    public function listOfTwoArraysInput(InputList $list): bool
    {
        return true;
    }

    /** @param InputList|ItemInput[] $list */
    #[Query]
    public function listOrArrayWithItemsInput(InputList|array $list): bool
    {
        return true;
    }
}
