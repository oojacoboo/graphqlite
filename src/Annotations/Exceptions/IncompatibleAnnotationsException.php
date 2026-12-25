<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use BadMethodCallException;

/** @deprecated Do not catch it; what it reports cannot happen in GraphQLite 9, which removes it. */
class IncompatibleAnnotationsException extends BadMethodCallException
{
    public static function cannotUseFailWithAndHide(): self
    {
        return new self('You cannot use "FailWith" and "HideIfUnauthorized" annotations in the same method. These annotations are mutually exclusive.');
    }
}
