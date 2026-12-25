<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

use function class_alias;

/**
 * Factories are methods used to declare GraphQL input types.
 */
#[Attribute(Attribute::TARGET_METHOD)]
class Factory
{
    public function __construct(
        private readonly string|null $name = null,
        private readonly bool $default = true,
        private readonly string|null $description = null,
    ) {
        if ($name === null && $default === false) {
            throw new GraphQLRuntimeException('A #[Factory] that has "default=false" attribute must be given a name (i.e. add a name="FooBarInput" attribute).');
        }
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
