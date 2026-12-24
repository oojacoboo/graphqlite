<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff_key;
use function array_reverse;
use function assert;
use function count;
use function explode;
use function get_mangled_object_vars;
use function in_array;
use function is_a;

/**
 * The attributes of one field, input field or parameter
 *
 * Final in GraphQLite 9.
 */
class AttributeBag
{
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
     * Everything but the element, which PHP cannot serialize, so what is read from it is lost
     *
     * @return array<string, mixed> Key: the name of the property, after its class or "*" when it is not public
     */
    public function __serialize(): array
    {
        $private = "\0" . self::class . "\0";

        return array_diff_key(get_mangled_object_vars($this), [$private . 'element' => 0, $private . 'built' => 0]);
    }

    /** @param array<string, mixed> $data From 8.5 as well, where the given attributes were a private property of the child */
    public function __unserialize(array $data): void
    {
        $this->element = null;
        foreach ($data as $key => $value) {
            [$property, $class] = [...array_reverse(explode("\0", (string) $key)), '*'];
            if ($property === 'annotations' && in_array($class, [MiddlewareAnnotations::class, ParameterAnnotations::class], true)) {
                $property = 'given';
            }

            /** @var class-string $scope The class that can write a private property */
            $scope = $class === '*' ? static::class : $class;
            (function () use ($property, $value): void {
                $this->{$property} = $value;
            })->bindTo($this, $scope)();
        }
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
        foreach ($this->element?->getAttributes() ?? [] as $position => $attribute) {
            $name = $attribute->getName();
            if (! is_a($name, $attributeClass, true) || $this->isGiven($name)) {
                continue;
            }

            $built = $this->built[$position] ??= $attribute->newInstance();
            assert($built instanceof $attributeClass);
            $found[] = $built;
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
