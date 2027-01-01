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
use TheCodingMachine\GraphQLite\Attributes\Exceptions\OldAttributeNameException;

use function array_column;
use function array_map;
use function class_exists;
use function in_array;
use function method_exists;
use function preg_match;
use function stripos;
use function strtolower;

/**
 * Reads PHP attributes, matching interfaces and parent classes
 *
 * IS_INSTANCEOF also makes PHP load the class of each attribute. One that extends a final attribute, such as #[Right], is then a
 * fatal error; a read by the exact name would skip it, and leave its field open.
 */
final class AttributeReader
{
    /** @var array<string, int> The targets of each attribute class, which a class cannot change */
    private static array $targets = [];

    /**
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     * @param class-string<T> $attributeClass
     *
     * @return list<T>
     *
     * @throws OldAttributeNameException
     *
     * @template T of object
     * @template C of object
     */
    public static function all(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
        string $attributeClass,
    ): array {
        self::refuseOldNames($element);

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
     * @throws OldAttributeNameException
     *
     * @template T of object
     * @template C of object
     */
    public static function first(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
        string $attributeClass,
    ): object|null {
        self::refuseOldNames($element);

        return ($element->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF)[0] ?? null)?->newInstance();
    }

    /**
     * Refuses an attribute of the element that is written with its name of GraphQLite 8
     *
     * PHP skips an attribute whose class does not exist, so an old #[Security] would leave its field open without an error.
     *
     * @internal
     *
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     *
     * @throws OldAttributeNameException
     *
     * @template C of object
     */
    public static function refuseOldNames(
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
    ): void {
        foreach ($element->getAttributes() as $attribute) {
            $newName = self::findNewName($attribute->getName(), $element);
            if ($newName !== null) {
                throw OldAttributeNameException::on($attribute->getName(), $newName, $element);
            }
        }
    }

    /**
     * The name in the Attributes namespace of an attribute that PHP would skip, as its class in an Annotations namespace is gone
     *
     * That namespace is GraphQLite 8's, or the one of the class or trait the attribute is written in: `#[Annotations\Logged]`
     * resolves to it below an import that was renamed or removed, and `#[GraphQLite\Annotations\Logged]` to a GraphQLite namespace
     * in it. A class of that name in any other namespace belongs to another package.
     *
     * @internal
     *
     * @param ReflectionClass<C>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element
     *
     * @return class-string|null
     *
     * @template C of object
     */
    public static function findNewName(
        string $attributeName,
        ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant $element,
    ): string|null {
        if (stripos($attributeName, 'Annotations\\') === false || preg_match('/^(?:(.+)\\\\)?Annotations\\\\(\w+)$/i', $attributeName, $match) !== 1) {
            return null;
        }

        $newName = __NAMESPACE__ . '\\Attributes\\' . $match[2];
        if (! class_exists($newName) || class_exists($attributeName)) {
            return null;
        }

        $class = $element instanceof ReflectionClass ? $element : $element->getDeclaringClass();
        // A member that comes from a trait is declared by the class that uses the trait
        $writtenIn = $class === null ? [] : [$class, ...self::traitsOf($class)];
        $namespaces = [__NAMESPACE__];
        foreach ($writtenIn as $classOrTrait) {
            $namespace = $classOrTrait->getNamespaceName();
            $namespaces[] = $namespace;
            $namespaces[] = $namespace === '' ? 'GraphQLite' : $namespace . '\\GraphQLite';
        }

        return in_array(strtolower($match[1]), array_map(strtolower(...), $namespaces), true) ? $newName : null;
    }

    /**
     * The traits of the class, and those that they use themselves
     *
     * @param ReflectionClass<object> $class
     *
     * @return list<ReflectionClass<object>>
     */
    private static function traitsOf(ReflectionClass $class): array
    {
        $traits = [];
        foreach ($class->getTraits() as $trait) {
            $traits = [...$traits, $trait, ...self::traitsOf($trait)];
        }

        return $traits;
    }

    /**
     * Whether PHP allows the attribute on a parameter but not on a method
     *
     * @internal
     */
    public static function isOnlyForParameters(string $attributeClass): bool
    {
        return (self::targetsOf($attributeClass) & (Attribute::TARGET_PARAMETER | Attribute::TARGET_METHOD)) === Attribute::TARGET_PARAMETER;
    }

    /**
     * Whether the attribute tells by getTarget(), as in GraphQLite 8, that it is for one of the parameters
     *
     * GraphQLite 8 took no other name than that of a parameter, so an attribute that answers something else is for the method.
     * So is one that is not allowed on parameters, or whose getTarget() has another signature than the interface of GraphQLite 8.
     *
     * @internal
     *
     * @param ReflectionAttribute<object>|object $attribute Built only when its class has such a getTarget()
     * @param ReflectionParameter[] $refParameters
     */
    public static function namesParameter(object $attribute, array $refParameters): bool
    {
        $attributeClass = $attribute instanceof ReflectionAttribute ? $attribute->getName() : $attribute::class;
        $both = Attribute::TARGET_PARAMETER | Attribute::TARGET_METHOD;
        if (! class_exists($attributeClass) || (self::targetsOf($attributeClass) & $both) !== $both || ! method_exists($attributeClass, 'getTarget')) {
            return false;
        }

        $getTarget = new ReflectionMethod($attributeClass, 'getTarget');
        if (
            ! $getTarget->isPublic()
            || $getTarget->isStatic()
            || $getTarget->getNumberOfRequiredParameters() !== 0
            || (string) $getTarget->getReturnType() !== 'string'
        ) {
            return false;
        }

        $target = $getTarget->invoke($attribute instanceof ReflectionAttribute ? $attribute->newInstance() : $attribute);

        return in_array($target, array_column($refParameters, 'name'), true);
    }

    /** The targets of the nearest class that names them, or 0 when there is none */
    private static function targetsOf(string $attributeClass): int
    {
        if (isset(self::$targets[$attributeClass])) {
            return self::$targets[$attributeClass];
        }

        if (! class_exists($attributeClass)) {
            return 0;
        }

        return self::$targets[$attributeClass] = self::readTargets(new ReflectionClass($attributeClass));
    }

    /** @param ReflectionClass<object> $class */
    private static function readTargets(ReflectionClass $class): int
    {
        do {
            $declaration = self::first($class, Attribute::class);
            if ($declaration !== null) {
                return $declaration->flags;
            }

            $class = $class->getParentClass();
        } while ($class !== false);

        return 0;
    }
}
