<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

use function class_alias;

/**
 * The Input attribute must be put in a GraphQL input type class docblock and is used to map to the underlying PHP class
 * this is exposed via this input type.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Input
{
    private readonly bool $default;

    /** @param bool|null $default Null for true unless the input has a name */
    public function __construct(
        private readonly string|null $name = null,
        bool|null $default = null,
        private readonly string|null $description = null,
    ) {
        $this->default = $default ?? $name === null;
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

class_alias(Input::class, 'TheCodingMachine\GraphQLite\Annotations\Input');
