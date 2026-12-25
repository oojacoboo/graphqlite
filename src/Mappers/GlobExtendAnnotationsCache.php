<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

/**
 * What the #[ExtendType] of a class says: the class or the name it extends
 *
 * @internal
 */
final class GlobExtendAnnotationsCache
{
    /** @param class-string $sourceClass */
    public function __construct(
        public readonly string $sourceClass,
        private string|null $extendTypeClassName,
        private string|null $extendTypeName,
    )
    {
    }

    public function getExtendTypeClassName(): string|null
    {
        return $this->extendTypeClassName;
    }

    public function getExtendTypeName(): string|null
    {
        return $this->extendTypeName;
    }
}
