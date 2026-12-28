<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Types;

use TheCodingMachine\GraphQLite\Attributes\Autowire;
use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Prefetch;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\Book;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Services\ReviewRepository;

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
