<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\Query;

#[Attribute(Attribute::TARGET_METHOD)]
final class ApiQuery extends Query
{
}
