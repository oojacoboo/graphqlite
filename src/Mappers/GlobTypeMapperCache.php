<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use function array_keys;
use function assert;

/**
 * The types, inputs, factories and decorators that ClassFinderTypeMapper found
 *
 * @internal
 */
class GlobTypeMapperCache
{
    /** @var array<class-string<object>,class-string<object>> Maps a domain class to the class with the #[Type] attribute */
    private array $mapClassToTypeArray = [];
    /** @var array<string,class-string<object>> Maps a GraphQL type name to the class with the #[Type] attribute */
    private array $mapNameToType = [];
    /** @var array<class-string<object>,array{0: class-string<object>, 1: string}> Maps a domain class to the factory method that creates the input type in the form [classname, methodName] */
    private array $mapClassToFactory = [];
    /** @var array<string,array<int,string>> Maps a GraphQL input type name to the factory method that creates the input type in the form [classname, methodName] */
    private array $mapInputNameToFactory = [];
    /** @var array<string,array<int, array{0: class-string<object>, 1: string}>> Maps a GraphQL type name to one or many decorators (with the #[Decorate] attribute) */
    private array $mapInputNameToDecorator = [];
    /** @var array<class-string<object>,array{0: class-string<object>, 1: string, 2: string|null}> Maps a domain class to the input */
    private array $mapClassToInput = [];
    /** @var array<string,array{0: class-string<object>, 1: string|null}> Maps a GraphQL type name to the input */
    private array $mapNameToInput = [];

    /** @param array<string, GlobAttributesCache|null> $entries Null for a class without an attribute that matters here */
    public static function fromAttributes(array $entries): self
    {
        $cache = new self();

        foreach ($entries as $entry) {
            if ($entry === null) {
                continue;
            }

            $cache->addType($entry);
            $cache->addInputs($entry);
        }

        return $cache;
    }

    private function addType(GlobAttributesCache $entry): void
    {
        $typeClassName = $entry->typeClassName;
        if ($typeClassName === null) {
            return;
        }

        if ($entry->isDefaultType) {
            if (isset($this->mapClassToTypeArray[$typeClassName])) {
                throw DuplicateMappingException::createForType($typeClassName, $this->mapClassToTypeArray[$typeClassName], $entry->sourceClass);
            }

            $this->mapClassToTypeArray[$typeClassName] = $entry->sourceClass;
        }

        assert($entry->typeName !== null);
        $this->mapNameToType[$entry->typeName] = $entry->sourceClass;
    }

    private function addInputs(GlobAttributesCache $entry): void
    {
        $className = $entry->sourceClass;

        foreach ($entry->factories as $methodName => [$inputName, $inputClassName, $isDefault]) {
            $factory = [$className, $methodName];
            if ($isDefault) {
                if (isset($this->mapClassToFactory[$inputClassName])) {
                    throw DuplicateMappingException::createForFactory($inputClassName, $this->mapClassToFactory[$inputClassName][0], $this->mapClassToFactory[$inputClassName][1], $className, $methodName);
                }

                $this->mapClassToFactory[$inputClassName] = $factory;
            }

            $this->mapInputNameToFactory[$inputName] = $factory;
        }

        foreach ($entry->inputs as $inputName => [$isDefault, $description]) {
            if ($isDefault) {
                if (isset($this->mapClassToInput[$className])) {
                    throw DuplicateMappingException::createForDefaultInput($className);
                }

                $this->mapClassToInput[$className] = [$className, $inputName, $description];
            }

            if (isset($this->mapNameToInput[$inputName])) {
                throw DuplicateMappingException::createForTwoInputs($inputName, $this->mapNameToInput[$inputName][0], $className);
            }

            $this->mapNameToInput[$inputName] = [$className, $description];
        }

        foreach ($entry->decorators as $methodName => $inputName) {
            $this->mapInputNameToDecorator[$inputName][] = [$className, $methodName];
        }
    }

    /**
     * @param class-string<object> $className
     *
     * @return class-string<object>|null
     */
    public function getTypeByObjectClass(string $className): string|null
    {
        return $this->mapClassToTypeArray[$className] ?? null;
    }

    /** @return class-string<object>[] */
    public function getSupportedClasses(): array
    {
        return array_keys($this->mapClassToTypeArray);
    }

    /** @return class-string<object>|null */
    public function getTypeByGraphQLTypeName(string $graphqlTypeName): string|null
    {
        return $this->mapNameToType[$graphqlTypeName] ?? null;
    }

    /** @return array<int,string>|null Maps a GraphQL input type name to the factory method that creates the input type in the form [classname, methodname] */
    public function getFactoryByGraphQLInputTypeName(string $graphqlTypeName): array|null
    {
        return $this->mapInputNameToFactory[$graphqlTypeName] ?? null;
    }

    /** @return array<int, string[]>|null A pointer to the decorators methods [$className, $methodName] or null on cache miss */
    public function getDecorateByGraphQLInputTypeName(string $graphqlTypeName): array|null
    {
        return $this->mapInputNameToDecorator[$graphqlTypeName] ?? null;
    }

    /** @return string[]|null A pointer to the factory [$className, $methodName] or null on cache miss */
    public function getFactoryByObjectClass(string $className): array|null
    {
        return $this->mapClassToFactory[$className] ?? null;
    }

    /** @return array{0: class-string<object>, 1: string|null}|null */
    public function getInputByGraphQLInputTypeName(string $graphqlTypeName): array|null
    {
        return $this->mapNameToInput[$graphqlTypeName] ?? null;
    }

    /** @return array{0: class-string<object>, 1: string, 2: string|null}|null */
    public function getInputByObjectClass(string $className): array|null
    {
        return $this->mapClassToInput[$className] ?? null;
    }
}
