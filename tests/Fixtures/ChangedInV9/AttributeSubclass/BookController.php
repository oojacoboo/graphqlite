<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;

class BookController
{
    #[Query]
    public function book(): Book
    {
        return new Book();
    }

    #[Query]
    public function genre(): Genre
    {
        return Genre::Novel;
    }

    #[Mutation]
    public function addBook(BookInput $book): Book
    {
        return new Book();
    }
}
