<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

use function class_alias;

/** Refused where it is used: PHP ignores an attribute whose class is gone, and would publish the field without a word. */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class HideIfUnauthorized
{
}

class_alias(HideIfUnauthorized::class, 'TheCodingMachine\GraphQLite\Annotations\HideIfUnauthorized');
