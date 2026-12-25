<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiDecorate;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiFactory;

class BookFactory
{
    #[ApiFactory(name: 'NewBookInput')]
    public function createBook(string $title): Book
    {
        $book = new Book();
        $book->title = $title;

        return $book;
    }

    #[ApiDecorate(inputTypeName: 'NewBookInput')]
    public function decorateBook(Book $book, int $volume): Book
    {
        $book->title .= ' ' . $volume;

        return $book;
    }
}
