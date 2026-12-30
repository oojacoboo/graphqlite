<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function class_alias;
use function sprintf;

/**
 * Factories are methods used to declare GraphQL input types.
 *
 * @final In GraphQLite 9 PHP refuses a class that extends it
 */
#[Attribute(Attribute::TARGET_METHOD)]
class Factory
{
    private string|null $name;
    private bool $default;
    private string|null $description;

    /** @param mixed[] $attributes */
    public function __construct(
        array $attributes = [],
        string|null $name = null,
        bool|null $default = null,
        string|null $description = null,
    ) {
        $this->name = $name ?? $attributes['name'] ?? null;
        // This IS the default if no name is set and no "default" attribute is passed.
        $this->default = $default ?? $attributes['default'] ?? ! isset($attributes['name']);
        $this->description = $description ?? $attributes['description'] ?? null;

        if ($this->name === null && $this->default === false) {
            throw new GraphQLRuntimeException('A #[Factory] that has "default=false" attribute must be given a name (i.e. add a name="FooBarInput" attribute).');
        }

        if ($default !== null || isset($attributes['default']) || ! isset($attributes['name'])) {
            Deprecation::arrayArgument('Factory', $attributes, ['name', 'default', 'description']);

            return;
        }

        Deprecation::once(sprintf(
            'Passing an array to #[Factory] is deprecated and refused in GraphQLite 9. Write #[Factory(name: "%s", default: '
            . 'false%s)]; without default: false it becomes the default factory of its class.',
            (string) $this->name,
            isset($attributes['description']) ? ', description: ...' : '',
        ));
    }

    /**
     * Returns the name of the GraphQL input type.
     * If not specified, the name of the method should be used instead.
     */
    public function getName(): string|null
    {
        return $this->name;
    }

    /**
     * Returns true if this factory should map the return type of the factory by default.
     */
    public function isDefault(): bool
    {
        return $this->default;
    }

    /**
     * Returns the explicit description for the GraphQL input type produced by this factory,
     * or null if none was provided.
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

class_alias(Factory::class, 'TheCodingMachine\GraphQLite\Attributes\Factory');
