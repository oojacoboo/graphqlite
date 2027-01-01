<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Adds a field that BookExtension adds as well. */
#[ExtendType(name: 'Book')]
class OpenBookExtension
{
    #[Field]
    public function getIsbn(Book $book): string
    {
        return 'open';
    }
}
