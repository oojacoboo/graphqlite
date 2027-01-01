<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;

#[Input]
#[OneOf]
class BookReference
{
    #[Field]
    public string|null $isbn = null;

    #[Field]
    public string|null $title = null;
}
