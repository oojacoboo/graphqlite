<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Annotations\EnumValue;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(name: 'ProductTypes')]
enum ProductTypeEnum: string
{
    #[EnumValue]
    case FOOD = 'food';
    #[EnumValue]
    case NON_FOOD = 'non food';
}
