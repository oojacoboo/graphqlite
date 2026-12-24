<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;

#[Attribute(Attribute::TARGET_PARAMETER)]
final class ApiInputType extends UseInputType
{
}
