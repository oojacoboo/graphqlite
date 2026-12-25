<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use TheCodingMachine\GraphQLite\Attributes\AttributeBag;

/**
 * SourceFields are fields that are directly source from the base object into GraphQL.
 *
 * @deprecated Return or extend {@see SourceField}. Removed in GraphQLite 9.
 */
interface SourceFieldInterface
{
    /**
     * Returns the name of the GraphQL query/mutation/field.
     */
    public function getName(): string;

    /**
     * Returns the GraphQL return type of the field (as a string).
     * The string is the GraphQL output type name.
     */
    public function getOutputType(): string|null;

    /**
     * Returns the PHP return type of the field (as a string).
     * The string is the PHPDoc for the PHP type.
     */
    public function getPhpType(): string|null;

    /**
     * Returns the description of the GraphQL query/mutation/field.
     */
    public function getDescription(): string|null;

    /**
     * Returns the property name in the source class
     */
    public function getSourceName(): string|null;

    /** The attributes of the field */
    public function getAttributes(): AttributeBag;

    /** @return array<string, list<object>> Key: the name of the parameter */
    public function getParameterAttributes(): array;

    /**
     * If true, this source field should be fetched from a magic property (rather than from a getter)
     * In this case, getOutputType MUST NOT return null.
     */
    public function shouldFetchFromMagicProperty(): bool;
}
