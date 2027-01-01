<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(
    name: 'Color',
    useEnumValues: true,
)]
enum Color: string
{
    #[EnumValue]
    case Green = 'green';
    #[EnumValue]
    case Red   = 'red';
}
