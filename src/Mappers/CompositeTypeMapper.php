<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Exceptions\UncalledMethodException;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use TheCodingMachine\GraphQLite\Utils\UncalledMethods;

use function array_map;
use function array_merge;
use function array_unique;

/** Asks several type mappers; the first one that maps a class or a name wins, and all of them may add to a type */
class CompositeTypeMapper implements TypeMapperInterface, TypeExtenderInterface
{
    /** @var array<int,TypeMapperInterface> */
    private array $typeMappers = [];

    /** @var array<int,class-string>|null */
    private array|null $supportedClasses = null;

    /** @throws UncalledMethodException */
    public function addTypeMapper(TypeMapperInterface $typeMapper): void
    {
        UncalledMethods::refuseInTypeMapper($typeMapper);

        $this->typeMappers[] = $typeMapper;
        $this->supportedClasses = null;
    }

    /** @return array<int,class-string> */
    public function getSupportedClasses(): array
    {
        return $this->supportedClasses ??= array_unique(array_merge(...array_map(
            static fn (TypeMapperInterface $typeMapper): array => $typeMapper->getSupportedClasses(),
            $this->typeMappers,
        )));
    }

    /**
     * @param class-string $className
     *
     * @return MutableObjectType|MutableInterfaceType|null
     */
    public function mapClassToType(string $className): MutableInterface|null
    {
        foreach ($this->typeMappers as $typeMapper) {
            $type = $typeMapper->mapClassToType($className);
            if ($type !== null) {
                return $type;
            }
        }

        return null;
    }

    /**
     * @param class-string $className
     *
     * @return (ResolvableMutableInputInterface&InputObjectType)|null
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface|null
    {
        foreach ($this->typeMappers as $typeMapper) {
            $type = $typeMapper->mapClassToInputType($className);
            if ($type !== null) {
                return $type;
            }
        }

        return null;
    }

    /** @return (NamedType&Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType|MutableInterfaceType))|null */
    public function mapNameToType(string $typeName): (Type&NamedType)|null
    {
        foreach ($this->typeMappers as $typeMapper) {
            $type = $typeMapper->mapNameToType($typeName);
            if ($type !== null) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Whether a type mapper has an object or interface type with this name
     *
     * @internal
     */
    public function isExtendable(string $typeName): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            // Mapping the name would take the class with the #[Type] attribute out of the container
            $isExtendable = $typeMapper instanceof ClassFinderTypeMapper || $typeMapper instanceof self
                ? $typeMapper->isExtendable($typeName)
                : $typeMapper->mapNameToType($typeName) instanceof MutableInterface;
            if ($isExtendable) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param class-string $className
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     */
    public function extendTypeForClass(string $className, MutableInterface $type): void
    {
        foreach ($this->typeMappers as $typeMapper) {
            if (! ($typeMapper instanceof TypeExtenderInterface)) {
                continue;
            }

            $typeMapper->extendTypeForClass($className, $type);
        }
    }

    /** @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type */
    public function extendTypeForName(string $typeName, MutableInterface $type): void
    {
        foreach ($this->typeMappers as $typeMapper) {
            if (! ($typeMapper instanceof TypeExtenderInterface)) {
                continue;
            }

            $typeMapper->extendTypeForName($typeName, $type);
        }
    }

    /** @param ResolvableMutableInputInterface&InputObjectType $type */
    public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
    {
        foreach ($this->typeMappers as $typeMapper) {
            if (! ($typeMapper instanceof TypeExtenderInterface)) {
                continue;
            }

            $typeMapper->decorateInputTypeForName($typeName, $type);
        }
    }
}
