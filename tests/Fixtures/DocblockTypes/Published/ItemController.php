<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Published;

use Closure;
use Generator;
use Porpaginas\Arrays\ArrayResult;
use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Feed;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\InputList;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Item;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\ItemInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\ItemList;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\LastPage;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models\Page;
use TheCodingMachine\GraphQLite\Undefined;
use Traversable;

/** Each query has a type that DocblockTypesTest expects. */
final class ItemController
{
    /** @return Item[] */
    #[Query]
    public function listOfArray(): ItemList
    {
        return new ItemList();
    }

    /** @return ItemList|Item[]|null */
    #[Query]
    public function nullableListOfArray()
    {
        return null;
    }

    /** @return ItemList<Item> */
    #[Query]
    public function listOfGeneric(): ItemList
    {
        return new ItemList();
    }

    /** @return Item[] */
    #[Query]
    public function iterableOfArray(): iterable
    {
        return [new Item()];
    }

    /** @return ItemList<Item> */
    #[Query]
    public function iterableOfGeneric(): iterable
    {
        return new ItemList();
    }

    /** @return iterable|ItemList|Item[] */
    #[Query]
    public function iterableOrListOfArray()
    {
        return new ItemList();
    }

    /** @return iterable<Item>|Item[] */
    #[Query]
    public function iterableOrArray()
    {
        return [new Item()];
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

    /** @return iterable|Feed */
    #[Query]
    public function iterableOrFeed()
    {
        return new Feed();
    }

    /** @return Item[] */
    #[Query]
    public function feedOfArray(): Feed
    {
        return new Feed();
    }

    /** @return Feed<Item> */
    #[Query]
    public function feedOfGeneric(): Feed
    {
        return new Feed();
    }

    /** @return Item[] */
    #[Query]
    public function result(): Result
    {
        return new ArrayResult([new Item()]);
    }

    #[Query]
    public function feedOrItem(bool $feed): Feed|Item
    {
        return $feed ? new Feed() : new Item();
    }

    #[Query(outputType: 'Feed')]
    public function feedByOutputType(): Feed|false
    {
        return new Feed();
    }

    /** @return Item<Feed> */
    #[Query]
    public function genericItem(): Item
    {
        return new Item();
    }

    /** @return Page<Item> */
    #[Query]
    public function page()
    {
        return new Page();
    }

    /** @return Page<mixed> */
    #[Query]
    public function pageOfMixed(): Page
    {
        return new Page();
    }

    /** @return Page<Item>|null */
    #[Query]
    public function nullablePage(): Page|null
    {
        return new Page();
    }

    #[Query]
    public function pageOrLastPage(): Page|LastPage
    {
        return new LastPage();
    }

    /** @return Page<Item> */
    #[Query(outputType: '[Item!]!')]
    public function pageByOutputType()
    {
        return [new Item()];
    }

    /** @return void */
    #[Query]
    public function docblockVoid()
    {
    }

    /** @return Closure(): Item */
    #[Query]
    public function closure(): Closure
    {
        return static fn (): Item => new Item();
    }

    /** @return Closure(): ?Item */
    #[Query]
    public function closureOfNullable(): Closure
    {
        return static fn (): Item|null => null;
    }

    /** @return Closure(): (Item|null) */
    #[Query]
    public function closureOfItemOrNull(): Closure
    {
        return static fn (): Item|null => null;
    }

    /** @return Closure(): Item[] */
    #[Query]
    public function closureOfArray(): Closure
    {
        return static fn (): array => [new Item()];
    }

    /** @return Closure(): (Item[]|null) */
    #[Query]
    public function closureOfNullableArray(): Closure
    {
        return static fn (): array|null => null;
    }

    /** @return (Closure(): Item)|null */
    #[Query]
    public function nullableClosure(): Closure|null
    {
        return null;
    }

    /** @return Closure(): void */
    #[Query]
    public function closureOfVoid(): Closure
    {
        return static function (): void {
        };
    }

    /** @param int|null $nullable */
    #[Query]
    public function numbers(int|Undefined $optional, int|null|Undefined $nullable): bool
    {
        return true;
    }

    /** @param InputList|ItemInput[] $list */
    #[Query]
    public function listInput(InputList $list): bool
    {
        return true;
    }

    /** @param InputList $list */
    #[Query]
    public function listOrArrayInput(InputList|array $list): bool
    {
        return true;
    }

    /** @param iterable|InputList $list */
    #[Query]
    public function listOrIterableInput($list): bool
    {
        return true;
    }

    /** @param InputList|Item[] $list */
    #[Query]
    public function listOfOutputInput(InputList $list): bool
    {
        return true;
    }

    #[Mutation]
    public function touch(): void
    {
    }
}
