<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_key_exists;
use function class_alias;

/**
 * The Input attribute must be put in a GraphQL input type class docblock and is used to map to the underlying PHP class
 * this is exposed via this input type.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Input
{
    private string|null $name = null;

    private bool $default;

    private string|null $description = null;

    /** @param mixed[] $attributes */
    public function __construct(
        array $attributes = [],
        string|null $name = null,
        bool|null $default = null,
        string|null $description = null,
    ) {
        if (array_key_exists('update', $attributes)) {
            throw new GraphQLRuntimeException('#[Input(update: ...)] was removed in GraphQLite 9. Write a separate #[Input] class whose optional fields are typed T|Undefined.');
        }

        Deprecation::arrayArgument('Input', $attributes, ['name', 'default', 'description']);

        $this->name = $name ?? $attributes['name'] ?? null;
        $this->default = $default ?? $attributes['default'] ?? $this->name === null;
        $this->description = $description ?? $attributes['description'] ?? null;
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
}

class_alias(Input::class, 'TheCodingMachine\GraphQLite\Attributes\Input');
