<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Replaces a field of the class and one of its parent class. */
#[ExtendType(class: Book::class)]
class BookExtension
{
    #[Field]
    #[StaffOnly]
    public function getIsbn(Book $book): string
    {
        return 'for staff';
    }

    #[Field]
    #[StaffOnly]
    public function getPrice(Book $book): string
    {
        return 'for staff';
    }
}
