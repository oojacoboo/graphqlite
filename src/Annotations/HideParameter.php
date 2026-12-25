<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

/**
 * Use this attribute to tell GraphQLite to ignore a parameter and not expose it as an input parameter.
 * This is only possible if the parameter has a default value.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class HideParameter
{
}

class_alias(HideParameter::class, 'TheCodingMachine\GraphQLite\Attributes\HideParameter');
