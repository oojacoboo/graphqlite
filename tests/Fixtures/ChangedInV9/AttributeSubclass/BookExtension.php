<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiExtendType;

#[ApiExtendType(class: Book::class)]
class BookExtension
{
    #[Field]
    public function pages(Book $book): int
    {
        return 300;
    }
}
