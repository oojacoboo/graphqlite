<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

/**
 * What the #[ExtendType] of a class says: the class or the name it extends
 *
 * @internal
 */
final readonly class GlobExtendAnnotationsCache
{
    /** @param class-string $sourceClass */
    public function __construct(
        public string $sourceClass,
        public string|null $extendTypeClassName,
        public string|null $extendTypeName,
    ) {
    }
}
