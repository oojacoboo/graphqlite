<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

/**
 * Applies to all GraphQL "Type" annotations (Type and Input)
 *
 * Removed in GraphQLite 9, where a naming strategy gets a {@see Type}; type `Type|TypeInterface` to support both versions.
 */
interface TypeInterface
{
    /**
     * If the Type is handled by itself.
     */
    public function isSelfType(): bool;

    /** @param class-string $className */
    public function setClass(string $className): void;

    /** @return class-string */
    public function getClass(): string;

    public function isDefault(): bool;

    public function getName(): string|null;
}
