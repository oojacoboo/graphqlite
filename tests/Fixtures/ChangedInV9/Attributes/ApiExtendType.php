<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;

#[Attribute(Attribute::TARGET_CLASS)]
final class ApiExtendType extends ExtendType
{
}
