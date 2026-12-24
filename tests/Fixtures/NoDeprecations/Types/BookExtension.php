<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Types;

use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Prefetch;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\Book;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Services\ReviewRepository;

#[ExtendType(class: Book::class)]
class BookExtension
{
    /** @param array<string, int> $reviewCounts */
    #[Field]
    public function getReviewCount(Book $book, #[Prefetch('prefetchReviewCounts')] array $reviewCounts): int
    {
        return $reviewCounts[$book->getTitle()];
    }

    /** @param array<string, int> $reviewCounts */
    #[Field]
    public function isReviewed(
        Book $book,
        #[Prefetch([ReviewRepository::class, 'countByTitle'])]
        array $reviewCounts,
    ): bool {
        return $reviewCounts[$book->getTitle()] > 0;
    }

    /**
     * @param iterable<Book> $books
     *
     * @return array<string, int>
     */
    public static function prefetchReviewCounts(iterable $books, #[Autowire] ReviewRepository $reviews): array
    {
        return $reviews->countByTitle($books);
    }
}
