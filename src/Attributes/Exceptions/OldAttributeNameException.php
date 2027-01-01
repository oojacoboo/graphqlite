<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes\Exceptions;

use LogicException;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;

use function sprintf;
use function str_replace;

/** An attribute written with its name of GraphQLite 8, which PHP would skip as that class is gone. */
class OldAttributeNameException extends LogicException
{
    /**
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     *
     * @template C of object
     */
    public static function on(
        string $attributeName,
        string $newName,
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
    ): self {
        return new self(sprintf(
            '#[%s] on %s: this class does not exist in GraphQLite 9, so PHP would skip the attribute. Use %s.',
            $attributeName,
            // The name of an anonymous class holds a NUL byte before the path of its file
            str_replace("\0", ' in ', self::describe($element)),
            $newName,
        ));
    }

    /**
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     *
     * @template C of object
     */
    private static function describe(ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element): string
    {
        if ($element instanceof ReflectionClass) {
            return $element->getName();
        }

        $member = ($element->getDeclaringClass()?->getName() ?? '') . '::';

        return match (true) {
            $element instanceof ReflectionMethod => $member . $element->getName() . '()',
            $element instanceof ReflectionProperty => $member . '$' . $element->getName(),
            $element instanceof ReflectionParameter => $member . $element->getDeclaringFunction()->getName() . '($' . $element->getName() . ')',
            default => $member . $element->getName(),
        };
    }
}
