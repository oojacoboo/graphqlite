<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Parameters;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use TheCodingMachine\GraphQLite\Types\EnumType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputObjectType;
use TheCodingMachine\GraphQLite\Undefined;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use UnitEnum;

use function array_key_exists;
use function assert;
use function get_object_vars;
use function is_array;
use function is_iterable;
use function is_object;

class InputTypeParameter implements InputTypeParameterInterface
{
    /** @param list<string> $descriptionItems Metadata rendered as a list after the description */
    public function __construct(
        private readonly string $name,
        private readonly InputType&Type $type,
        private readonly string|null $description,
        private readonly bool $hasDefaultValue,
        private readonly mixed $defaultValue,
        private readonly ArgumentResolver $argumentResolver,
        private readonly bool $refusesNull = false,
        private readonly bool $acceptsUndefined = false,
        private readonly array $descriptionItems = [],
    )
    {
    }

    /** @param array<string, mixed> $args */
    public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $info): mixed
    {
        if (array_key_exists($this->name, $args)) {
            // The GraphQL type can be nullable where the PHP type is not: a field kept optional (a setter with a
            // default, a `T|Undefined` type, a default the schema can't show), a type named outright, or a null
            // variable inside an input literal.
            if ($args[$this->name] === null && ($this->refusesNull || $this->getType() !== $this->type)) {
                throw NullArgumentException::create($this->name);
            }

            return $this->argumentResolver->resolve($source, $args[$this->name], $context, $info, $this->type);
        }

        if ($this->hasDefaultValue) {
            return $this->defaultValue;
        }

        // Special case: if an argument is not provided for a factory BUT the factory can be instantiated without
        // passing any argument. Let's resolve that.
        if ($this->type instanceof ResolvableMutableInputObjectType && $this->type->isInstantiableWithoutParameters()) {
            return $this->argumentResolver->resolve($source, [], $context, $info, $this->type);
        }

        throw MissingArgumentException::create($this->name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** The type in the schema: nullable when the default holds a hidden enum case, as the field is optional without one */
    public function getType(): InputType&Type
    {
        if (! $this->type instanceof NonNull || ! $this->isDefaultValueHidden()) {
            return $this->type;
        }

        $type = $this->type->getWrappedType();
        assert($type instanceof InputType);

        return $type;
    }

    public function hasDefaultValue(): bool
    {
        // Unfortunately, we can't treat Undefined as a regular kind of default value. In this context,
        // $defaultValue refers to the default value on GraphQL level - e.g. the value that's printed
        // into the schema, returned in introspection and substituted by webonyx/graphql when a GraphQL
        // query is executed. Unlike regular defaults, this one shouldn't be treated as such -
        // because GraphQL itself doesn't have a concept of undefined values, at least not on Schema level.
        // It would fail to serialize during printing/introspection.
        return $this->hasDefaultValue && $this->defaultValue !== Undefined::VALUE && ! $this->isDefaultValueHidden();
    }

    /** Whether the default holds an enum case that the schema doesn't expose */
    private function isDefaultValueHidden(): bool
    {
        return $this->hasDefaultValue && self::holdsHiddenCase($this->defaultValue, $this->type);
    }

    private static function holdsHiddenCase(mixed $value, Type $type): bool
    {
        $type = Type::getNullableType($type);

        if ($type instanceof EnumType) {
            return $value instanceof UnitEnum && ! $type->exposes($value);
        }

        if ($type instanceof ListOfType && is_iterable($value)) {
            foreach ($value as $item) {
                if (self::holdsHiddenCase($item, $type->getWrappedType())) {
                    return true;
                }
            }
        }

        if ($type instanceof InputObjectType && is_object($value)) {
            foreach (get_object_vars($value) as $name => $fieldValue) {
                // Asking for the field builds all of them, which only a value that can hold a case needs
                if (! is_object($fieldValue) && ! is_array($fieldValue)) {
                    continue;
                }

                if ($type->hasField($name) && self::holdsHiddenCase($fieldValue, $type->getField($name)->getType())) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue !== Undefined::VALUE ? $this->defaultValue : null;
    }

    /** Whether an omitted value resolves to Undefined, a default GraphQL can't print */
    public function isDefaultValueUndefined(): bool
    {
        return $this->hasDefaultValue && $this->defaultValue === Undefined::VALUE;
    }

    /** Whether the receiving PHP type contains Undefined */
    public function acceptsUndefined(): bool
    {
        return $this->acceptsUndefined;
    }

    /** Whether an explicit null is refused, because the receiving PHP parameter or property can't hold it */
    public function refusesNull(): bool
    {
        return $this->refusesNull;
    }

    public function getDescription(): string
    {
        return DescriptionResolver::appendItems($this->description, $this->descriptionItems) ?? '';
    }
}
