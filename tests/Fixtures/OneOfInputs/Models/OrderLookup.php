<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;

/** A OneOf input with another one as a field */
#[Input]
#[OneOf]
final class OrderLookup
{
    #[Field]
    public ProductLookup|null $product = null;

    #[Field]
    public string|null $number = null;
}
