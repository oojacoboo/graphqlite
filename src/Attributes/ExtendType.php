<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use BadMethodCallException;

use function class_alias;
use function ltrim;

/**
 * Put on a class to add fields to the GraphQL type of another PHP class, or to the type with the given name.
 */
#[Attribute(Attribute::TARGET_CLASS)]
class ExtendType
{
    /** @var class-string<object>|null */
    private readonly string|null $class;

    /** @param class-string<object>|null $class */
    public function __construct(
        string|null $class = null,
        private readonly string|null $name = null,
        private readonly string|null $description = null,
    ) {
        /** @var class-string<object>|null $class */
        $class = $class === null ? null : ltrim($class, '\\');
        $this->class = $class;
        if (! $class && ! $name) {
            throw new BadMethodCallException('In attribute #[ExtendType], missing one of the compulsory parameter "class" or "name".');
        }
    }

    /**
     * The class whose type is extended, or null when the attribute names the type
     *
     * @return class-string<object>|null
     */
    public function getClass(): string|null
    {
        return $this->class;
    }

    public function getName(): string|null
    {
        return $this->name;
    }

    /**
     * Returns the explicit description contributed by this type extension, or null if none was provided.
     *
     * A GraphQL type carries exactly one description. If both the base #[Type] and this #[ExtendType]
     * (or multiple #[ExtendType] attributes targeting the same class) provide a description, the
     * schema builder throws DuplicateDescriptionOnTypeException. Descriptions may therefore live on
     * #[Type] OR on at most one #[ExtendType], never on both.
     */
    public function getDescription(): string|null
    {
        return $this->description;
    }
}

class_alias(ExtendType::class, 'TheCodingMachine\GraphQLite\Annotations\ExtendType');
