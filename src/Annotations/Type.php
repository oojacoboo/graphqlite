<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_key_exists;
use function class_alias;
use function ltrim;

/**
 * The Type attribute must be put in a GraphQL type class attribute and is used to map to the underlying PHP class
 * this is exposed via this type.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class Type
{
    /** @var class-string<object>|null */
    private string|null $class;

    private string|null $name;

    private bool $default;

    private bool $useEnumValues;

    private string|null $description;

    /**
     * @param mixed[] $attributes
     * @param class-string<object>|null $class
     */
    public function __construct(
        array $attributes = [],
        string|null $class = null,
        string|null $name = null,
        bool|null $default = null,
        bool|null $useEnumValues = null,
        string|null $description = null,
    ) {
        if (array_key_exists('external', $attributes)) {
            throw new GraphQLRuntimeException('#[Type(external: ...)] was removed in GraphQLite 9. Remove it: a type is external when it names a class.');
        }

        Deprecation::arrayArgument('Type', $attributes, ['class', 'name', 'default', 'useEnumValues', 'description']);

        $class = $class ?? $attributes['class'] ?? null;
        /** @var class-string<object>|null $class */
        $class = $class === null ? null : ltrim($class, '\\');
        $this->class = $class;
        $this->name = $name ?? $attributes['name'] ?? null;

        // If no value is passed for default, "default" = true
        $this->default = $default ?? $attributes['default'] ?? true;
        $this->useEnumValues = $useEnumValues ?? $attributes['useEnumValues'] ?? false;
        $this->description = $description ?? $attributes['description'] ?? null;
    }

    /**
     * The class that the type describes, as the attribute names it; null when it is the class that has the attribute
     *
     * @return class-string<object>|null
     */
    public function getClass(): string|null
    {
        return $this->class;
    }

    /** Whether the class that has the attribute is the GraphQL type itself */
    public function isSelfType(): bool
    {
        return $this->class === null;
    }

    /**
     * Returns the GraphQL output name for this type.
     */
    public function getName(): string|null
    {
        return $this->name;
    }

    /**
     * Returns true if this type should map the targeted class by default.
     */
    public function isDefault(): bool
    {
        return $this->default;
    }

    /**
     * Returns true if this enum type
     */
    public function useEnumValues(): bool
    {
        return $this->useEnumValues;
    }

    /**
     * Returns the explicit description for this GraphQL type, or null if none was provided.
     *
     * A null return means "no explicit description" and the schema builder may fall back to the
     * docblock summary (if docblock descriptions are enabled on the SchemaFactory). An explicit
     * empty string blocks the docblock fallback and produces an empty description.
     */
    public function getDescription(): string|null
    {
        return $this->description;
    }
}

class_alias(Type::class, 'TheCodingMachine\GraphQLite\Attributes\Type');
