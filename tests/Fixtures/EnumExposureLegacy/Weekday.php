<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumExposureLegacy;

use TheCodingMachine\GraphQLite\Annotations\Type;

/** Has no #[EnumValue], so mapping it is refused. */
#[Type]
enum Weekday: string
{
    /**
     * The first working day of the week.
     */
    case Monday = 'monday';
    case Tuesday = 'tuesday';
    case Wednesday = 'wednesday';
}
