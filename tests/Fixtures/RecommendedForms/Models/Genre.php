<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
enum Genre: string
{
    #[EnumValue(description: 'Invented stories.')]
    case Fiction = 'fiction';

    #[EnumValue]
    case Essay = 'essay';
}
