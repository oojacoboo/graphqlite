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
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_map;
use function class_exists;
use function sprintf;
use function str_starts_with;
use function strlen;
use function substr;

/** Reads PHP attributes, matching subclasses and aliased names */
final class AttributeReader
{
    /** GraphQLite 10 must refuse these names: without its class, PHP would skip an old #[Security] without an error */
    private const string OLD_NAMESPACE = __NAMESPACE__ . '\\Annotations\\';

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
            static fn (ReflectionAttribute $attribute): object => self::build($attribute, $element),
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

        return $attribute === null ? null : self::build($attribute, $element);
    }

    /**
     * Builds an attribute, and raises a notice when it is written with its old name
     *
     * @internal
     *
     * @param ReflectionAttribute<T> $attribute
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     *
     * @return T
     *
     * @template T of object
     * @template C of object
     */
    public static function build(
        ReflectionAttribute $attribute,
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
    ): object {
        $name = $attribute->getName();
        if (str_starts_with($name, self::OLD_NAMESPACE)) {
            Deprecation::once(sprintf(
                '#[%s] on %s: this name is deprecated and will be removed in GraphQLite 10. Use %s, the same class.',
                $name,
                self::describe($element),
                __NAMESPACE__ . '\\Attributes\\' . substr($name, strlen(self::OLD_NAMESPACE)),
            ), $name);
        }

        return $attribute->newInstance();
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

        $member = $element->getDeclaringClass()?->getName() . '::';

        return match (true) {
            $element instanceof ReflectionMethod => $member . $element->getName() . '()',
            $element instanceof ReflectionProperty => $member . '$' . $element->getName(),
            $element instanceof ReflectionParameter => $member . $element->getDeclaringFunction()->getName() . '($' . $element->getName() . ')',
            default => $member . $element->getName(),
        };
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
