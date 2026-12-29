<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

/** @final In GraphQLite 9 PHP refuses a class that extends it */
#[Attribute(Attribute::TARGET_METHOD)]
class Query extends AbstractGraphQLElement
{
}

class_alias(Query::class, 'TheCodingMachine\GraphQLite\Attributes\Query');
