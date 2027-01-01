<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes\Product;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;

enum Status
{
    #[EnumValue]
    case Listed;
}
