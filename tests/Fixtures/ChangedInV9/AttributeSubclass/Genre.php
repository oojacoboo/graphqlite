<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Annotations\EnumValue;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiType;

/** Published the same with and without the attribute. */
#[ApiType]
enum Genre: string
{
    #[EnumValue]
    case Novel = 'novel';
}
