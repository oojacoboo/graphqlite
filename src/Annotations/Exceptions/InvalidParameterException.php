<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use BadMethodCallException;
use ReflectionClass;
use ReflectionMethod;

use function class_alias;
use function sprintf;

class InvalidParameterException extends BadMethodCallException
{
    /** @param class-string $attribute */
    public static function attributeOnMethod(string $attribute, ReflectionMethod $method): self
    {
        return new self(sprintf(
            '#[%s] is on %s::%s(). Put it on the parameter it is for.',
            (new ReflectionClass($attribute))->getShortName(),
            $method->getDeclaringClass()->getName(),
            $method->getName(),
        ));
    }

    public static function parameterNotFoundFromSourceField(string $parameter, string $annotationClass, ReflectionMethod $reflectionMethod): self
    {
        return new self(sprintf('Could not find parameter "%s" declared in annotation "%s". This annotation is itself declared in a SourceField attribute targeting resolver "%s::%s()".', $parameter, $annotationClass, $reflectionMethod->getDeclaringClass()->getName(), $reflectionMethod->getName()));
    }
}

class_alias(InvalidParameterException::class, 'TheCodingMachine\GraphQLite\Attributes\Exceptions\InvalidParameterException');
