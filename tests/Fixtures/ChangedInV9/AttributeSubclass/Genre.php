<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiEnumType;

#[ApiEnumType(name: 'BookGenre')]
enum Genre: string
{
    #[EnumValue]
    case Novel = 'novel';
}
