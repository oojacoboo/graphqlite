<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate\Lease;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;

enum Status: string
{
    #[EnumValue]
    case Active = 'active';
}
