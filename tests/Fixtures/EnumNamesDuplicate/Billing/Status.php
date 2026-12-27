<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate\Billing;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;

enum Status: string
{
    #[EnumValue]
    case Open = 'open';
}
