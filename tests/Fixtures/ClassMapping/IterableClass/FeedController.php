<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\IterableClass;

use TheCodingMachine\GraphQLite\Annotations\Query;

class FeedController
{
    #[Query]
    public function feed(): Feed
    {
        return new Feed();
    }

    /** @return Feed|Item[] */
    #[Query]
    public function feedOfItems(): Feed
    {
        return new PagedFeed();
    }
}
