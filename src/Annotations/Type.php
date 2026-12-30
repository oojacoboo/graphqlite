<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use RuntimeException;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\ClassNotFoundException;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_key_exists;
use function class_alias;
use function class_exists;
use function interface_exists;
use function ltrim;

/**
 * The Type attribute must be put in a GraphQL type class attribute and is used to map to the underlying PHP class
 * this is exposed via this type.
 *
 * @final In GraphQLite 9 PHP refuses a class that extends it
 */
#[Attribute(Attribute::TARGET_CLASS)]
class Type implements TypeInterface
{
    /** @var class-string|null */
    private string|null $class = null;

    private string|null $name = null;

    private bool $default = true;

    /**
     * Is the class having the attribute a GraphQL type itself?
     */
    private bool $selfType = false;

    private bool $useEnumValues = false;

    private string|null $description = null;

    /**
     * @param mixed[] $attributes
     * @param class-string|null $class
     */
    public function __construct(
        array $attributes = [],
        string|null $class = null,
        string|null $name = null,
        bool|null $default = null,
        bool|null $external = null,
        bool|null $useEnumValues = null,
        string|null $description = null,
    ) {
        if ($external !== null || array_key_exists('external', $attributes)) {
            Deprecation::once(
                ($external ?? $attributes['external']) === false && ($class ?? $attributes['class'] ?? null) !== null
                    ? '#[Type(external: false)] is deprecated and refused in GraphQLite 9. Remove it, and the class too: a type '
                        . 'that names no class is its own class.'
                    : '#[Type(external: ...)] is deprecated and refused in GraphQLite 9. Remove it: a type is external when it '
                        . 'names a class.',
            );
        }

        Deprecation::arrayArgument(
            'Type',
            $attributes,
            ['class', 'name', 'default', 'useEnumValues', 'description'],
            refused: ['external'],
        );

        $external = $external ?? $attributes['external'] ?? null;
        $class = $class ?? $attributes['class'] ?? null;
        if ($class !== null) {
            $this->setClass($class);
        } else {
            $this->selfType = true;
        }

        $this->name = $name ?? $attributes['name'] ?? null;

        // If no value is passed for default, "default" = true
        $this->default = $default ?? $attributes['default'] ?? true;
        $this->useEnumValues = $useEnumValues ?? $attributes['useEnumValues'] ?? false;
        $this->description = $description ?? $attributes['description'] ?? null;

        if ($external === null) {
            return;
        }

        $this->selfType = ! $external;
    }

    /**
     * Returns the fully qualified class name of the targeted class.
     *
     * Answers null in GraphQLite 9 when the type is its own class, which {@see isSelfType()} tells in both.
     *
     * @return class-string
     */
    public function getClass(): string
    {
        if ($this->class === null) {
            throw new RuntimeException('Empty class for #[Type] attribute. You MUST create the Type attribute object using the GraphQLite AnnotationReader');
        }

        return $this->class;
    }

    /** @deprecated Pass the class to the constructor. Removed in GraphQLite 9. */
    public function setClass(string $className): void
    {
        $className = ltrim($className, '\\');
        if (! class_exists($className) && ! interface_exists($className)) {
            throw ClassNotFoundException::couldNotFindClass($className);
        }
        $this->class = $className;

        if (! interface_exists($className)) {
            return;
        }

        if ($this->default === false) {
            throw new GraphQLRuntimeException('Problem in attribute #[Type] for interface "' . $className . '": you cannot use the default="false" attribute on interfaces');
        }
    }

    public function isSelfType(): bool
    {
        return $this->selfType;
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
