<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Services;

use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\Book;

class ReviewRepository
{
    /**
     * @param iterable<Book> $books
     *
     * @return array<string, int>
     */
    public function countByTitle(iterable $books): array
    {
        $counts = [];
        foreach ($books as $book) {
            $counts[$book->getTitle()] = 3;
        }

        return $counts;
    }
}
