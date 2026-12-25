<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use LogicException;

use function class_alias;

class TooManyAttributesException extends LogicException
{
    public static function forClass(string $className): self
    {
        return new self('Expected at most one #[' . $className . '] attribute');
    }
}

class_alias(TooManyAttributesException::class, 'TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException');
