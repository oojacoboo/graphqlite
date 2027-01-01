<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

/**
 * Use this attribute to tell GraphQLite to inject the current logged user as an input parameter.
 * If the parameter is not nullable, the user MUST be logged to access the resource.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class InjectUser
{
}
