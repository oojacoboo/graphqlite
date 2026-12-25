<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\PorpaginasExtension;

use Porpaginas\Arrays\ArrayResult;
use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Annotations\Query;

class ItemController
{
    /** @return Item[] */
    #[Query]
    public function items(): Result
    {
        return new ArrayResult([new Item()]);
    }

    #[Query]
    public function itemPage(): ItemPage
    {
        return new ItemPage();
    }

    #[Query(outputType: 'Note')]
    public function note(): Note
    {
        return new Note();
    }
}
