<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results;

use TheCodingMachine\GraphQLite\Annotations\Query;

class PageController
{
    #[Query]
    public function page(): ItemPage
    {
        return new ItemPage();
    }

    /** @return ItemPage|Item[] */
    #[Query]
    public function pageWithArray(): ItemPage
    {
        return new ItemPage();
    }
}
