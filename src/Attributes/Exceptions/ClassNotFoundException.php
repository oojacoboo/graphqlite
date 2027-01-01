<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes\Exceptions;

use InvalidArgumentException;

use function sprintf;

class ClassNotFoundException extends InvalidArgumentException
{
    public static function inAttribute(string $className, string $attribute, string $declaringClass): self
    {
        return new self(sprintf("Could not autoload class '%s' defined in #[%s] attribute of class '%s'", $className, $attribute, $declaringClass));
    }
}
