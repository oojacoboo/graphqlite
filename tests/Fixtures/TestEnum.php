<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;

enum TestEnum: string
{
    #[EnumValue]
    case ON = 'on';
    #[EnumValue]
    case OFF = 'off';
}
