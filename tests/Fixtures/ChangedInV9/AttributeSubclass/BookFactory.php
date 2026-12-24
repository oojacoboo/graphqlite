<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiDecorate;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;

class BookFactory
{
    #[ApiFactory]
    public function createBook(string $title): Book
    {
        return new Book();
    }

    #[ApiDecorate(inputTypeName: 'BookInput')]
    public function decorateBook(Book $book, string $title): Book
    {
        return $book;
    }

    #[Broken]
    public function helper(): void
    {
    }
}
