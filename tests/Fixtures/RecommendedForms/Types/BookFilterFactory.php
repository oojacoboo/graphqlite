<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Types;

use TheCodingMachine\GraphQLite\Attributes\Decorate;
use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Attributes\HideParameter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\BookFilter;

class BookFilterFactory
{
    #[Factory]
    public function createBookFilter(string $title, #[HideParameter] int $limit = 5): BookFilter
    {
        $filter = new BookFilter($title);
        $filter->limit = $limit;

        return $filter;
    }

    #[Factory(name: 'ShortBookFilter', default: false)]
    public function createShortBookFilter(string $title): BookFilter
    {
        return $this->createBookFilter($title, 1);
    }

    #[Decorate('BookFilterInput')]
    public function limit(BookFilter $filter, int|null $limit = null): BookFilter
    {
        $filter->limit = $limit ?? $filter->limit;

        return $filter;
    }
}
