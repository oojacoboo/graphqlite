<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Annotations\EnumValue;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiType;

/** GraphQLite 9 has no string values to publish, so nothing changes. */
#[ApiType(name: 'Rating', useEnumValues: true)]
enum Rating: int
{
    #[EnumValue]
    case Good = 1;
}
