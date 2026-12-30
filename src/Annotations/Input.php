<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use RuntimeException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_key_exists;
use function class_alias;

/**
 * The Input attribute must be put in a GraphQL input type class docblock and is used to map to the underlying PHP class
 * this is exposed via this input type.
 *
 * @final In GraphQLite 9 PHP refuses a class that extends it
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Input implements TypeInterface
{
    /** @var class-string|null */
    private string|null $class = null;

    private string|null $name = null;

    private bool $default;

    private string|null $description = null;

    private bool $update;

    /** @param mixed[] $attributes */
    public function __construct(
        array $attributes = [],
        string|null $name = null,
        bool|null $default = null,
        string|null $description = null,
        bool|null $update = null,
    ) {
        if ($update !== null || array_key_exists('update', $attributes)) {
            Deprecation::once(! ($update ?? $attributes['update'])
                ? '#[Input(update: false)] is deprecated and refused in GraphQLite 9. Remove it; false is the default.'
                : '#[Input(update: ...)] is deprecated and refused in GraphQLite 9. Write a separate #[Input] class whose optional '
                    . 'fields are typed with Undefined and default to Undefined::VALUE, and apply only the values that are not '
                    . 'Undefined. A plain PHP default would be published and overwrite what is stored.');
        }

        Deprecation::arrayArgument('Input', $attributes, ['name', 'default', 'description'], refused: ['update']);

        $this->name = $name ?? $attributes['name'] ?? null;
        $this->default = $default ?? $attributes['default'] ?? $this->name === null;
        $this->description = $description ?? $attributes['description'] ?? null;
        $this->update = $update ?? $attributes['update'] ?? false;
    }

    /**
     * Returns the fully qualified class name of the targeted class.
     *
     * @deprecated An input is always the class it is on. Removed in GraphQLite 9.
     *
     * @return class-string
     */
    public function getClass(): string
    {
        if ($this->class === null) {
            throw new RuntimeException('Empty class for #[Input] attribute. You MUST create the Input attribute object using the GraphQLite AnnotationReader');
        }

        return $this->class;
    }

    /**
     * @deprecated An input is always the class it is on. Removed in GraphQLite 9.
     *
     * @param class-string $className
     */
    public function setClass(string $className): void
    {
        $this->class = $className;
    }

    /**
     * Returns the GraphQL input name for this type.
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
     * Returns description about this input type.
     */
    public function getDescription(): string|null
    {
        return $this->description;
    }

    /**
     * Returns true if this type should behave as update resource.
     * Such input type has all fields optional and without default value in the documentation.
     *
     * @deprecated Look at the types of the fields. Removed in GraphQLite 9.
     */
    public function isUpdate(): bool
    {
        return $this->update;
    }

    /**
     * By default there isn't support for defining the type outside
     * This is used by the #[Type] attribute with the "external" attribute.
     *
     * @deprecated An input is always the class it is on. Removed in GraphQLite 9.
     */
    public function isSelfType(): bool
    {
        return true;
    }
}

class_alias(Input::class, 'TheCodingMachine\GraphQLite\Attributes\Input');
