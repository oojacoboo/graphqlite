<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenCase;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
enum Moderation: string
{
    #[EnumValue]
    case Visible = 'visible';

    case Muted = 'muted_internally';
}
