<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Attribute;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;

use function array_map;
use function class_exists;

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

    /**
     * Whether PHP allows the attribute on a parameter but not on a method, going by the nearest class that names its targets
     *
     * @internal
     */
    public static function isOnlyForParameters(string $attributeClass): bool
    {
        $class = class_exists($attributeClass) ? new ReflectionClass($attributeClass) : false;
        while ($class !== false) {
            $declaration = self::first($class, Attribute::class);
            if ($declaration !== null) {
                return ($declaration->flags & (Attribute::TARGET_PARAMETER | Attribute::TARGET_METHOD)) === Attribute::TARGET_PARAMETER;
            }

            $class = $class->getParentClass();
        }

        return false;
    }
}
