<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Controllers;

use TheCodingMachine\GraphQLite\Annotations\InjectUser;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Subscription;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\Book;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\BookFilter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\BookReference;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\Genre;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\Publication;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\Shelf;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\UpdateBookInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models\User;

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
