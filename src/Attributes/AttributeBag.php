<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Closure;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff_key;
use function array_intersect_key;
use function array_reverse;
use function assert;
use function count;
use function explode;
use function get_mangled_object_vars;
use function in_array;
use function is_a;
use function method_exists;
use function property_exists;

/**
 * The attributes of one field, input field or parameter
 *
 * Final in GraphQLite 9.
 */
class AttributeBag
{
    /** The names under which 8.5 serialized the given attributes */
    private const GIVEN_IN_85 = [
        "\0" . MiddlewareAnnotations::class . "\0annotations",
        "\0" . ParameterAnnotations::class . "\0annotations",
    ];

    /** @var array<int, object> The attributes of the element built so far, by position */
    private array $built = [];

    /**
     * @param array<int, object> $given Attributes that were built already, such as those listed inside a #[SourceField]
     * @param ReflectionMethod|ReflectionProperty|ReflectionParameter|null $element Read when an attribute is asked for
     */
    public function __construct(
        protected array $given = [],
        private ReflectionMethod|ReflectionProperty|ReflectionParameter|null $element = null,
    ) {
    }

    /**
     * Everything __sleep() names, or everything, but the element: PHP cannot serialize it, so what is read from it is lost
     *
     * @return array<string, mixed> Key: the name of the property, after its class or "*" when it is not public
     */
    public function __serialize(): array
    {
        // First, because it may change properties
        $names = method_exists($this, '__sleep') ? $this->__sleep() : null;
        $private = "\0" . self::class . "\0";
        $properties = array_diff_key(get_mangled_object_vars($this), [$private . 'element' => 0, $private . 'built' => 0]);
        if ($names === null) {
            return $properties;
        }

        $named = [];
        foreach ($names as $name) {
            $name = in_array($name, self::GIVEN_IN_85, true) ? 'given' : $name;
            $named += [$name => 0, "\0*\0" . $name => 0, "\0" . static::class . "\0" . $name => 0];
        }

        return array_intersect_key($properties, $named);
    }

    /** @param array<array-key, mixed> $data From 8.5 as well, where the given attributes were a private property of the child */
    public function __unserialize(array $data): void
    {
        $this->element = null;
        foreach ($data as $key => $value) {
            $key = in_array($key, self::GIVEN_IN_85, true) ? 'given' : (string) $key;
            [$property, $class] = [...array_reverse(explode("\0", $key)), '*'];
            /** @var class-string $scope Before PHP 8.4 only the class that declares a readonly property can write it */
            $scope = match (true) {
                $class !== '*' => $class,
                property_exists($this, $property) => (new ReflectionProperty($this, $property))->class,
                default => static::class,
            };
            /** @var Closure(): void $write Null only when PHP refuses the scope, and then the call throws */
            $write = (function () use ($property, $value): void {
                $this->{$property} = $value;
            })->bindTo($this, $scope);
            $write();
        }

        if (! method_exists($this, '__wakeup')) {
            return;
        }

        $this->__wakeup();
    }

    /**
     * @param class-string<T> $attributeClass
     *
     * @return list<T>
     *
     * @template T of object
     */
    public function all(string $attributeClass): array
    {
        Deprecation::loadAttributeClass($attributeClass);

        /** @var list<T> $found */
        $found = [];
        $element = $this->element;
        if ($element !== null) {
            foreach ($element->getAttributes() as $position => $attribute) {
                $name = $attribute->getName();
                if (! is_a($name, $attributeClass, true) || $this->isGiven($name)) {
                    continue;
                }

                Deprecation::attribute($name, $element);
                $built = $this->built[$position] ??= $attribute->newInstance();
                assert($built instanceof $attributeClass);
                $found[] = $built;
            }
        }

        foreach ($this->given as $attribute) {
            if (! ($attribute instanceof $attributeClass)) {
                continue;
            }

            $found[] = $attribute;
        }

        return $found;
    }

    /**
     * @param class-string<T> $attributeClass
     *
     * @return T|null
     *
     * @throws TooManyAnnotationsException when there is more than one.
     *
     * @template T of object
     */
    public function get(string $attributeClass): object|null
    {
        $attributes = $this->all($attributeClass);
        if (count($attributes) > 1) {
            throw TooManyAnnotationsException::forClass($attributeClass);
        }

        return $attributes[0] ?? null;
    }

    /** Whether the element's attributes of this class are among the given ones already */
    protected function isGiven(string $attributeName): bool
    {
        return false;
    }
}
