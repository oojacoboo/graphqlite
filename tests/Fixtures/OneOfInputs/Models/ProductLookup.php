<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;

#[Input]
#[OneOf]
final class ProductLookup
{
    public function __construct(
        #[Field]
        public readonly string|null $sku = null,
        #[Field]
        public readonly int|null $id = null,
    ) {
    }
}
