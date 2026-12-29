<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class ApiField extends Field
{
}
