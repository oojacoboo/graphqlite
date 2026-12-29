<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

/**
 * Use this attribute to tell GraphQLite to ignore a parameter and not expose it as an input parameter.
 * This is only possible if the parameter has a default value.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class HideParameter
{
}
