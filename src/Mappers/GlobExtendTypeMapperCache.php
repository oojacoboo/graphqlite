<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use ReflectionClass;

use function assert;

/**
 * The cached results of a GlobTypeMapper
 */
class GlobExtendTypeMapperCache
{
    /** @var array<string,array<string,string>> Maps a domain class to one or many type extenders (with the @ExtendType annotation) The array of type extenders has a key and value equals to FQCN */
    private array $mapClassToExtendTypeArray = [];
    /** @var array<string,array<string,string>> Maps a GraphQL type name to one or many type extenders (with the @ExtendType annotation) The array of type extenders has a key and value equals to FQCN */
    private array $mapNameToExtendType = [];

    /**
     * Merges annotations of a given class in the global cache.
     *
     * @deprecated In GraphQLite 9 fromAnnotations() replaces it.
     *
     * @param ReflectionClass<object>|class-string $sourceClass
     */
    public function registerAnnotations(ReflectionClass|string $sourceClass, GlobExtendAnnotationsCache $globExtendAnnotationsCache): void
    {
        $className = $sourceClass instanceof ReflectionClass ? $sourceClass->getName() : $sourceClass;

        $typeClassName = $globExtendAnnotationsCache->getExtendTypeClassName();
        if ($typeClassName !== null) {
            // The class counts when the attribute has a name as well
            $this->mapClassToExtendTypeArray[$typeClassName][$className] = $className;

            return;
        }

        $typeName = $globExtendAnnotationsCache->getExtendTypeName();
        assert($typeName !== null);
        $this->mapNameToExtendType[$typeName][$className] = $className;
    }

    /** @return array<string,array<string,string>> The classes with the #[ExtendType] attribute by the class they extend */
    public function getExtensionsByClass(): array
    {
        return $this->mapClassToExtendTypeArray;
    }

    /** @return array<string,array<string,string>> The classes with the #[ExtendType] attribute by the type name they extend */
    public function getExtensionsByName(): array
    {
        return $this->mapNameToExtendType;
    }

    /** @return array<string,string>|null An array of classes with the @ExtendType annotation (key and value = FQCN) */
    public function getExtendTypesByObjectClass(string $className): array|null
    {
        return $this->mapClassToExtendTypeArray[$className] ?? null;
    }

    /** @return array<string,string>|null An array of classes with the @ExtendType annotation (key and value = FQCN) */
    public function getExtendTypesByGraphQLTypeName(string $graphqlTypeName): array|null
    {
        return $this->mapNameToExtendType[$graphqlTypeName] ?? null;
    }
}
