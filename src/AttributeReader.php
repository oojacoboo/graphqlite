<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use ReflectionAttribute;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;

use function array_map;

/** Reads PHP attributes, matching subclasses and aliased names */
final class AttributeReader
{
    /**
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     * @param class-string<T> $attributeClass
     *
     * @return list<T>
     *
     * @template T of object
     * @template C of object
     */
    public static function all(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
        string $attributeClass,
    ): array {
        return array_map(
            static fn (ReflectionAttribute $attribute): object => $attribute->newInstance(),
            $element->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF),
        );
    }

    /**
     * The first one, building no other
     *
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     * @param class-string<T> $attributeClass
     *
     * @return T|null
     *
     * @template T of object
     * @template C of object
     */
    public static function first(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
        string $attributeClass,
    ): object|null {
        $attribute = $element->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF)[0] ?? null;

        return $attribute?->newInstance();
    }
}
