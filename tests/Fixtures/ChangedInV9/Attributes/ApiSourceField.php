<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes\SourceField;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class ApiSourceField extends SourceField
{
}
