<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Type;

/** Has no #[EnumValue], so mapping it is refused. */
#[Type]
enum Size
{
    case Small;
}
