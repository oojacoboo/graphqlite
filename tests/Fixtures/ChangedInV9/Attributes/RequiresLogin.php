<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Declares that it may be put on a class, so its author reads it there. */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class RequiresLogin extends Logged
{
}
