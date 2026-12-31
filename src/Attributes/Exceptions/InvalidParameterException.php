<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes\Exceptions;

use BadMethodCallException;
use ReflectionClass;
use ReflectionMethod;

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

    /** @param class-string $attribute */
    public static function attributeWithTargetOnMethod(string $attribute, ReflectionMethod $method): self
    {
        return new self(sprintf(
            '%s GraphQLite 9 does not call its getTarget(). If the attribute is for the method, rename or remove getTarget().',
            self::attributeOnMethod($attribute, $method)->getMessage(),
        ));
    }

    /** @param class-string $attribute */
    public static function attributeWithTargetInSourceField(string $attribute, string $field, ReflectionMethod $method): self
    {
        return new self(sprintf(
            'The attributes of #[SourceField(name: "%s")] must be attributes of the field, and %s is for a parameter of %s::%s(). '
            . 'Pass it as parameterAttributes: ["parameterName" => [...]]. GraphQLite 9 does not call its getTarget(). '
            . 'If the attribute is for the field, rename or remove getTarget().',
            $field,
            $attribute,
            $method->getDeclaringClass()->getName(),
            $method->getName(),
        ));
    }

    public static function parameterNotFoundFromSourceField(string $parameter, string $attributeClass, ReflectionMethod $reflectionMethod): self
    {
        return new self(sprintf('Could not find parameter "%s" declared in attribute "%s". This attribute is itself declared in a SourceField attribute targeting resolver "%s::%s()".', $parameter, $attributeClass, $reflectionMethod->getDeclaringClass()->getName(), $reflectionMethod->getName()));
    }
}
