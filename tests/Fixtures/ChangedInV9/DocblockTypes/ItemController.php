<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\DocblockTypes;

use ArrayObject;
use Generator;
use TheCodingMachine\GraphQLite\Annotations\Query;
use Traversable;

class ItemController
{
    #[Query]
    public function feedOrItem(): Feed|Item
    {
        return new Feed();
    }

    #[Query]
    public function feedOrFalse(): Feed|false
    {
        return new Feed();
    }

    /** @return ItemList|Item[]|Feed */
    #[Query]
    public function listOrFeed()
    {
        return new ItemList();
    }

    /** @return Page<Item> */
    #[Query]
    public function page()
    {
        return [new Item()];
    }

    #[Query]
    public function feedOrItemInput(InputList|ItemInput $list): bool
    {
        return true;
    }

    /** @return Item[]|null */
    #[Query]
    public function feedOfItems(): Feed|null
    {
        return new Feed();
    }

    #[Query]
    public function albumOrLiveAlbum(): Album|LiveAlbum
    {
        return new Album();
    }

    #[Query]
    public function feedOrDraftFeed(): Feed|DraftFeed
    {
        return new Feed();
    }

    #[Query]
    public function feedOrLiveFeed(): Feed|LiveFeed
    {
        return new Feed();
    }

    /** @return Feed|iterable<Item> */
    #[Query]
    public function feedOrIterableOfItems()
    {
        return new Feed();
    }

    /** @return ItemList|Item[]|iterable<Item> */
    #[Query]
    public function listOrIterableOfItems()
    {
        return new ItemList();
    }

    /** @return iterable|Feed */
    #[Query]
    public function iterableFeed()
    {
        return new Feed();
    }

    /** @return iterable|ItemList|Item[] */
    #[Query]
    public function iterableList()
    {
        return new ItemList();
    }

    #[Query(outputType: 'Feed')]
    public function feedByOutputType(): Feed|false
    {
        return new Feed();
    }

    /** @return Page<Item> */
    #[Query(outputType: '[Item!]!')]
    public function pageByOutputType()
    {
        return [new Item()];
    }

    /** @return Item[] */
    #[Query]
    public function pageByDocblock(): iterable
    {
        return [new Item()];
    }

    /** @return ArrayObject<int, Item> */
    #[Query]
    public function arrayObject(): ArrayObject
    {
        return new ArrayObject([new Item()]);
    }

    /** @return Generator<int, Item> */
    #[Query]
    public function generator(): Generator
    {
        yield new Item();
    }

    /** @return Traversable<Item> */
    #[Query]
    public function traversable(): Traversable
    {
        return new ItemList();
    }

    /** @return ItemList<Item> */
    #[Query]
    public function genericList(): ItemList
    {
        return new ItemList();
    }

    /** @param InputList|ItemInput[] $list */
    #[Query]
    public function listAndDocblockList(InputList|array $list): bool
    {
        return true;
    }

    /** @param InputList $list */
    #[Query]
    public function listNamedOnly(InputList|array $list): bool
    {
        return true;
    }

    /** @param InputList|null $list */
    #[Query]
    public function listAndIterableOrNull(iterable|null $list): bool
    {
        return true;
    }

    /** @param InputList|null $list */
    #[Query]
    public function listAndNullableIterable(?iterable $list): bool
    {
        return true;
    }

    /** @param InputList|iterable<ItemInput> $list */
    #[Query]
    public function listOrIterableOfInputs($list): bool
    {
        return true;
    }

    /** @param InputList|ItemInput[] $list */
    #[Query]
    public function inputList(InputList $list): bool
    {
        return true;
    }
}
