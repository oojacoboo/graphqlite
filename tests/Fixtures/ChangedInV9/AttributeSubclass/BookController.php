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

    #[Query]
    public function binding(): Binding
    {
        return Binding::Hardcover;
    }

    #[Query]
    public function condition(): Condition
    {
        return Condition::Mint;
    }

    #[Query]
    public function genre(): Genre
    {
        return Genre::Novel;
    }

    #[Query]
    public function language(): Language
    {
        return Language::English;
    }

    #[Query]
    public function rating(): Rating
    {
        return Rating::Good;
    }

    #[Mutation]
    public function addBook(BookInput $book): Book
    {
        return new Book();
    }
}
