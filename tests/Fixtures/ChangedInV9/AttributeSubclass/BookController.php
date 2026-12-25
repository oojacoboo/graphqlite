<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;

class BookController
{
    #[Query]
    public function book(): Book
    {
        return new Book();
    }

    #[Mutation]
    public function addBook(BookInput $book): Book
    {
        return new Book();
    }

    #[Mutation]
    public function saveBook(Book $book): Book
    {
        return $book;
    }
}
