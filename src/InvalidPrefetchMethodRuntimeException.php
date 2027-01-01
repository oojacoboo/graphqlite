<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use ReflectionMethod;

class InvalidPrefetchMethodRuntimeException extends GraphQLRuntimeException
{
    public static function fromInvalidCallable(
        ReflectionMethod $reflector,
        string $parameterName,
        InvalidCallableRuntimeException $e,
    ): self
    {
        return new self(
            '#[Prefetch] attribute on parameter $' . $parameterName . ' in ' . $reflector->getDeclaringClass()->getName() . '::' . $reflector->getName() .
            ' specifies a callable that is invalid: ' . $e->getMessage(),
            previous: $e,
        );
    }
}
