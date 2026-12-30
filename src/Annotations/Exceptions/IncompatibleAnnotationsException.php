<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use BadMethodCallException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

/** @deprecated Do not catch it; what it reports cannot happen in GraphQLite 9, which removes it. */
class IncompatibleAnnotationsException extends BadMethodCallException
{
    public static function cannotUseFailWithAndHide(): self
    {
        return new self('You cannot use "FailWith" and "HideIfUnauthorized" annotations in the same method. These annotations are mutually exclusive.');
    }

    /** @deprecated Throw an exception of your own. Removed in GraphQLite 9. */
    public static function middlewareAnnotationsUnsupported(): self
    {
        Deprecation::removed(
            'IncompatibleAnnotationsException::middlewareAnnotationsUnsupported()',
            'Throw an exception of your own.',
        );

        return new self('You cannot use Middleware annotations for properties that are hydrated via constructor.');
    }
}
