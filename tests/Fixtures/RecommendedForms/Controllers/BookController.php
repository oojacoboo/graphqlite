<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Controllers;

use TheCodingMachine\GraphQLite\Attributes\InjectUser;
use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Subscription;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\Book;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\BookFilter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\BookReference;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\Genre;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\Publication;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\Shelf;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\UpdateBookInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models\User;

class BookController
{
    /** @return iterable<Book> */
    #[Query]
    public function books(BookFilter|null $filter = null): iterable
    {
        yield new Book($filter->title ?? 'Indiana');
        yield new Book('Valentine');
    }

    /** @return Shelf<Book> */
    #[Query]
    public function shelf(#[UseInputType('ShortBookFilter')] BookFilter|null $filter = null): Shelf
    {
        return new Shelf([new Book('Shelf of ' . ($filter->limit ?? 10))]);
    }

    /** @return Publication[] */
    #[Query]
    public function publications(): array
    {
        return [new Book('Indiana')];
    }

    #[Query]
    public function me(#[InjectUser] User $user): User
    {
        return $user;
    }

    #[Mutation]
    public function updateBook(BookReference $reference, UpdateBookInput $input): Book
    {
        $book = new Book($input->getTitle());
        if ($input->genre instanceof Genre) {
            $book->genre = $input->genre;
        }

        return $book;
    }

    #[Subscription(outputType: 'Book')]
    public function bookPublished(): void
    {
    }
}
