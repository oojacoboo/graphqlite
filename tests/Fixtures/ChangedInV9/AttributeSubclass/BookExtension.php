<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiExtendType;

#[ApiExtendType(class: Book::class)]
class BookExtension
{
    #[Field]
    public function publisher(Book $book): string
    {
        return 'Penguin';
    }
}
