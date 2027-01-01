<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Factories;

use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models\BookReference;

#[OneOf]
final class BookReferenceFactory
{
    #[Factory]
    public function create(string|null $isbn = null, string|null $title = null): BookReference
    {
        return new BookReference($isbn, $title);
    }
}
