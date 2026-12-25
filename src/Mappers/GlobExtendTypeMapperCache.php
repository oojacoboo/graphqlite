<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use function assert;

/**
 * The #[ExtendType] classes that ClassFinderTypeMapper found
 *
 * @internal
 */
class GlobExtendTypeMapperCache
{
    /** @var array<string,array<string,string>> Maps a domain class to one or many type extenders (with the #[ExtendType] attribute) The array of type extenders has a key and value equals to FQCN */
    private array $mapClassToExtendTypeArray = [];
    /** @var array<string,array<string,string>> Maps a GraphQL type name to one or many type extenders (with the #[ExtendType] attribute) The array of type extenders has a key and value equals to FQCN */
    private array $mapNameToExtendType = [];

    /** @param array<string, GlobExtendAttributesCache|null> $entries Null for a class without #[ExtendType] */
    public static function fromAttributes(array $entries): self
    {
        $cache = new self();

        foreach ($entries as $entry) {
            if ($entry === null) {
                continue;
            }

            $className = $entry->sourceClass;
            if ($entry->extendTypeClassName !== null) {
                // The class counts when the attribute has a name as well
                $cache->mapClassToExtendTypeArray[$entry->extendTypeClassName][$className] = $className;

                continue;
            }

            assert($entry->extendTypeName !== null);
            $cache->mapNameToExtendType[$entry->extendTypeName][$className] = $className;
        }

        return $cache;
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

    /** @return array<string,string>|null An array of classes with the #[ExtendType] attribute (key and value = FQCN) */
    public function getExtendTypesByObjectClass(string $className): array|null
    {
        return $this->mapClassToExtendTypeArray[$className] ?? null;
    }

    /** @return array<string,string>|null An array of classes with the #[ExtendType] attribute (key and value = FQCN) */
    public function getExtendTypesByGraphQLTypeName(string $graphqlTypeName): array|null
    {
        return $this->mapNameToExtendType[$graphqlTypeName] ?? null;
    }
}
