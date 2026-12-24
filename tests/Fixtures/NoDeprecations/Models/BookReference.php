<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\NoDeprecations\Models;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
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
