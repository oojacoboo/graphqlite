<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use ReflectionAttribute;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_map;

/** Reads PHP attributes, matching subclasses and aliased names */
final class AttributeReader
{
    /**
     * @param ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     * @param class-string<T> $attributeClass
     *
     * @return list<T>
     *
     * @template T of object
     */
    public static function all(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
        string $attributeClass,
    ): array {
        return array_map(
            static function (ReflectionAttribute $attribute) use ($element): object {
                Deprecation::attribute($attribute->getName(), $element);

                return $attribute->newInstance();
            },
            $element->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF),
        );
    }

    /**
     * The first one, building no other
     *
     * @param ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     * @param class-string<T> $attributeClass
     *
     * @return T|null
     *
     * @template T of object
     */
    public static function first(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
        string $attributeClass,
    ): object|null {
        $attribute = $element->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF)[0] ?? null;

        if ($attribute === null) {
            return null;
        }

        Deprecation::attribute($attribute->getName(), $element);

        return $attribute->newInstance();
    }
}
