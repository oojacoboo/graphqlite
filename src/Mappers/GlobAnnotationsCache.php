<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

/**
 * What the attributes of a class say that matter to ClassFinderTypeMapper
 *
 * @internal
 */
final readonly class GlobAnnotationsCache
{
    /**
     * @param class-string<object> $sourceClass
     * @param class-string<object>|null $typeClassName Null when the class has no #[Type]
     * @param string|null $typeName Null when the class has no #[Type]
     * @param array<string, array{0: string, 1: class-string<object>, 2: bool}> $factories By method: the input name, the class it makes and whether it is the default
     * @param array<string, string> $decorators By method: the name of the input it decorates
     * @param array<string, array{0: bool, 1: string|null}> $inputs By input name: whether it is the default, and its description
     */
    public function __construct(
        public string $sourceClass,
        public string|null $typeClassName,
        public string|null $typeName,
        public bool $isDefaultType,
        public array $factories,
        public array $decorators,
        public array $inputs,
    ) {
    }
}
