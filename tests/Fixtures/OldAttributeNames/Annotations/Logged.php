<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNames\Annotations;

use Attribute;

/** An application's own attribute, in a namespace and under a name that GraphQLite 8 used too. */
#[Attribute(Attribute::TARGET_METHOD)]
class Logged
{
}
