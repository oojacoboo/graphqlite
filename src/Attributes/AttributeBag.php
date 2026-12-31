<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Error;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\OldAttributeNameException;

use function assert;
use function class_exists;
use function count;
use function interface_exists;
use function is_a;
use function sprintf;

/** The attributes of one field, input field or parameter */
final class AttributeBag
{
    /** @var array<int, object> The attributes of the element built so far, by position */
    private array $built = [];

    /**
     * @param array<int, object> $given Attributes that were built already, such as those listed inside a #[SourceField]
     * @param ReflectionMethod|ReflectionProperty|ReflectionParameter|null $element Read when an attribute is asked for
     */
    public function __construct(
        private readonly array $given = [],
        private readonly ReflectionMethod|ReflectionProperty|ReflectionParameter|null $element = null,
    ) {
    }

    /**
     * Those that were built already, whatever their class
     *
     * @internal
     *
     * @return array<int, object>
     */
    public function given(): array
    {
        return $this->given;
    }

    /**
     * @param class-string<T> $attributeClass
     *
     * @return list<T> Those of the element first
     *
     * @template T of object
     */
    public function all(string $attributeClass): array
    {
        // Asking for a class that does not exist is a mistake, and is_a() would only answer that nothing has it
        if (! class_exists($attributeClass) && ! interface_exists($attributeClass)) {
            throw new Error(sprintf('Class "%s" not found', $attributeClass));
        }

        /** @var list<T> $found */
        $found = [];
        if ($this->element !== null) {
            foreach ($this->element->getAttributes() as $position => $attribute) {
                $newName = AttributeReader::findNewName($attribute->getName(), $this->element);
                if ($newName !== null) {
                    throw OldAttributeNameException::on($attribute->getName(), $newName, $this->element);
                }

                if (! is_a($attribute->getName(), $attributeClass, true)) {
                    continue;
                }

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
     * @throws TooManyAttributesException when there is more than one.
     *
     * @template T of object
     */
    public function get(string $attributeClass): object|null
    {
        $attributes = $this->all($attributeClass);
        if (count($attributes) > 1) {
            throw TooManyAttributesException::forClass($attributeClass);
        }

        return $attributes[0] ?? null;
    }
}
