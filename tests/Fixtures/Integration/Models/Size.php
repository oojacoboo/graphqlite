<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
enum Size
{
    #[EnumValue]
    case S;
    #[EnumValue]
    case M;
    #[EnumValue]
    case L;
}
