<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives\Discovery;

use ReflectionClass;
use TheCodingMachine\GraphQLite\Directives\TypeSystemDirective;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;

use function array_filter;
use function array_values;

/**
 * Finds classes in the configured namespaces that implement {@see TypeSystemDirective}, cached the
 * same way as {@see \TheCodingMachine\GraphQLite\Mappers\ClassFinderTypeMapper}.
 *
 * @internal
 */
final class DirectiveClassFinder
{
    public function __construct(
        private readonly ClassFinder $classFinder,
        private readonly ClassFinderComputedCache $classFinderComputedCache,
    ) {
    }

    /** @return list<class-string<TypeSystemDirective>> */
    public function findDirectives(): array
    {
        /** @var list<class-string<TypeSystemDirective>> $directives */
        $directives = $this->classFinderComputedCache->compute(
            $this->classFinder,
            'directives',
            static function (ReflectionClass $refClass): string|null {
                if ($refClass->isAbstract() || $refClass->isInterface() || $refClass->isEnum()) {
                    return null;
                }

                if (! $refClass->implementsInterface(TypeSystemDirective::class)) {
                    return null;
                }

                /** @var class-string<TypeSystemDirective> $directiveClass */
                $directiveClass = $refClass->getName();

                return $directiveClass;
            },
            static fn (array $entries): array => array_values(array_filter($entries)),
        );

        return $directives;
    }
}
