<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

/** @final In GraphQLite 9 PHP refuses a class that extends it */
#[Attribute(Attribute::TARGET_METHOD)]
class Subscription extends AbstractGraphQLElement
{
}

class_alias(Subscription::class, 'TheCodingMachine\GraphQLite\Attributes\Subscription');
