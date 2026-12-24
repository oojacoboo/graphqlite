<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function assert;
use function count;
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
        private readonly ReflectionMethod|ReflectionProperty|ReflectionParameter|null $element = null,
    ) {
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

        if ($found === []) {
            Deprecation::unknownAttributeClass($attributeClass);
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
