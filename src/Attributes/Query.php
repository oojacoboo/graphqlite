<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

use function class_alias;

#[Attribute(Attribute::TARGET_METHOD)]
class Query extends AbstractGraphQLElement
{
}

class_alias(Query::class, 'TheCodingMachine\GraphQLite\Annotations\Query');
