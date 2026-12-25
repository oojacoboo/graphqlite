<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Annotations\EnumValue;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiType;

#[ApiType(useEnumValues: true)]
enum Language: string
{
    #[EnumValue]
    case English = 'en';
}
