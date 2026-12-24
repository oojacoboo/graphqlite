<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

/**
 * Applies to all GraphQL "Type" annotations (Type and Input)
 *
 * @deprecated Type against {@see Type}, or `Type|TypeInterface` to support both versions. Removed in GraphQLite 9.
 */
interface TypeInterface
{
    /**
     * If the Type is handled by itself.
     */
    public function isSelfType(): bool;

    public function setClass(string $className): void;

    /** @return class-string<object> */
    public function getClass(): string;

    public function isDefault(): bool;

    public function getName(): string|null;
}
