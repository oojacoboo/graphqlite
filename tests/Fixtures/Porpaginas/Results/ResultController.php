<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results;

use Porpaginas\Arrays\ArrayResult;
use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Annotations\Query;

class ResultController
{
    /** @return Item[] */
    #[Query]
    public function items(): Result
    {
        return new ArrayResult([new Item(), new Item()]);
    }

    /** @return ArrayResult|Item[] */
    #[Query]
    public function arrayResult(): ArrayResult
    {
        return new ArrayResult([new Item()]);
    }

    /** @return Result|Item[]|null */
    #[Query]
    public function nullableItems(): Result|null
    {
        return null;
    }

    /** @return Result<Item> */
    #[Query]
    public function genericItems(): Result
    {
        return new ArrayResult([new Item()]);
    }

    /** @return string[] */
    #[Query]
    public function words(): Result
    {
        return new ArrayResult(['one', 'two']);
    }

    /** @return Named[] */
    #[Query]
    public function named(): Result
    {
        return new ArrayResult([new Tag()]);
    }
}
