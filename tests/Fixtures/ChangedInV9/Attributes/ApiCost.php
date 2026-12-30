<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Attributes\Cost;

#[Attribute(Attribute::TARGET_METHOD)]
final class ApiCost extends Cost
{
}
