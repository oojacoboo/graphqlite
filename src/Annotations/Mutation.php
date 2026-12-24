<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

#[Attribute(Attribute::TARGET_METHOD)]
class Mutation extends AbstractGraphQLElement
{
}

class_alias(Mutation::class, 'TheCodingMachine\GraphQLite\Attributes\Mutation');
