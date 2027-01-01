<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\StripFieldPrefixes;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Product::class)]
#[SourceField(name: 'name')]
#[SourceField(name: 'stock')]
class ProductType
{
}
