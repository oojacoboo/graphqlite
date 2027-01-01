<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final class Subscription extends AbstractGraphQLElement
{
}
