<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
enum Position: int
{
    #[EnumValue]
    case Off = 0;
    #[EnumValue]
    case On  = 1;
}
