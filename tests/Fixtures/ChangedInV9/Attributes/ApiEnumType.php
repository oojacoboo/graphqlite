<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Attribute(Attribute::TARGET_CLASS)]
final class ApiEnumType extends Type
{
}
