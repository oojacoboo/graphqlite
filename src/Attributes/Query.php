<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class Query extends AbstractGraphQLElement
{
}
