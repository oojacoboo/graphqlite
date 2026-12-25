<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields;

use Attribute;

/** Read by the test's middleware, which returns null for the field. */
#[Attribute(Attribute::TARGET_METHOD)]
final class LeaveOut
{
}
