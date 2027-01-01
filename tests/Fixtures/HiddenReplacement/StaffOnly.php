<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use Attribute;

/** Its field is left out of the schema of everyone else. */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY)]
final class StaffOnly
{
}
