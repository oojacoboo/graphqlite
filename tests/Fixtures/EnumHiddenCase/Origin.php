<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenCase;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(useEnumValues: true)]
enum Origin: string
{
    #[EnumValue]
    case Author = 'author';

    case Import = 'imported_internally';
}
