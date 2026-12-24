<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use Not\Installed\Marker;

/** An attribute of a package whose own dependency is not installed; loading it throws. */
#[Attribute]
final class Broken implements Marker
{
}
