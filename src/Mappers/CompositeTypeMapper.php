<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use Throwable;

use function array_flip;
use function array_key_exists;
use function array_map;
use function array_merge;
use function array_unique;
use function get_debug_type;
use function get_parent_class;
use function sprintf;

class CompositeTypeMapper implements TypeMapperInterface, TypeExtenderInterface
{
    /** @var array<int,TypeMapperInterface> */
    private array $typeMappers = [];

    /**
     * The cache of supported classes.
     *
     * @var array<int,string>
     */
    private array|null $supportedClasses = null;

    /**
     * The classes each type mapper lists, or null once a class it does not list has been reported.
     *
     * @var array<int,array<string,int>|null>
     */
    private array $listedClasses = [];

    public function addTypeMapper(TypeMapperInterface $typeMapper): void
    {
        $this->typeMappers[] = $typeMapper;
    }

    /**
     * Returns true if this type mapper can map the $className FQCN to a GraphQL type.
     *
     * @param class-string<object> $className
     */
    public function canMapClassToType(string $className): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canMapClassToType($className)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Maps a PHP fully qualified class name to a GraphQL type.
     *
     * @param class-string<object> $className
     * @param (OutputType&Type)|null $subType
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToType(string $className, OutputType|null $subType): MutableInterface
    {
        foreach ($this->typeMappers as $position => $typeMapper) {
            if ($typeMapper->canMapClassToType($className)) {
                $type = $typeMapper->mapClassToType($className, $subType);
                $this->expectListedClass($position, $className, $type);

                return $type;
            }
        }

        throw CannotMapTypeException::createForType($className);
    }

    /**
     * Returns the list of classes that have matching input GraphQL types.
     *
     * @return array<int,string>
     */
    public function getSupportedClasses(): array
    {
        if ($this->supportedClasses === null) {
            if ($this->typeMappers === []) {
                $this->supportedClasses = [];
            } else {
                $supportedClassesArrays = array_map(static function (TypeMapperInterface $typeMapper) {
                    return $typeMapper->getSupportedClasses();
                }, $this->typeMappers);
                $this->supportedClasses = array_unique(array_merge(...$supportedClassesArrays));
            }
        }

        return $this->supportedClasses;
    }

    /**
     * Returns true if this type mapper can map the $className FQCN to a GraphQL input type.
     *
     * @param class-string<object> $className
     */
    public function canMapClassToInputType(string $className): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canMapClassToInputType($className)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Maps a PHP fully qualified class name to a GraphQL input type.
     *
     * @param class-string<object> $className
     *
     * @return ResolvableMutableInputInterface&InputObjectType
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canMapClassToInputType($className)) {
                return $typeMapper->mapClassToInputType($className);
            }
        }
        throw CannotMapTypeException::createForInputType($className);
    }

    /**
     * Returns a GraphQL type by name (can be either an input or output type)
     *
     * @param string $typeName The name of the GraphQL type
     *
     * @return NamedType&Type&((ResolvableMutableInputInterface&InputObjectType)|MutableInterface)
     */
    public function mapNameToType(string $typeName): Type&NamedType
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canMapNameToType($typeName)) {
                return $typeMapper->mapNameToType($typeName);
            }
        }
        throw CannotMapTypeException::createForName($typeName);
    }

    /**
     * Returns true if this type mapper can map the $typeName GraphQL name to a GraphQL type.
     *
     * @param string $typeName The name of the GraphQL type
     */
    public function canMapNameToType(string $typeName): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canMapNameToType($typeName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns true if this type mapper can extend an existing type for the $className FQCN
     *
     * @param class-string<object> $className
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     */
    public function canExtendTypeForClass(string $className, MutableInterface $type): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canExtendTypeForClass($className, $type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extends the existing GraphQL type that is mapped to $className.
     *
     * @param class-string<object> $className
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function extendTypeForClass(string $className, MutableInterface $type): void
    {
        foreach ($this->typeMappers as $typeMapper) {
            if (! $typeMapper->canExtendTypeForClass($className, $type)) {
                continue;
            }

            self::expectTypeExtender($typeMapper);
            $typeMapper->extendTypeForClass($className, $type);
        }
    }

    /**
     * Returns true if this type mapper can extend an existing type for the $typeName GraphQL type
     *
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     */
    public function canExtendTypeForName(string $typeName, MutableInterface $type): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canExtendTypeForName($typeName, $type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extends the existing GraphQL type that is mapped to the $typeName GraphQL type.
     *
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function extendTypeForName(string $typeName, MutableInterface $type): void
    {
        foreach ($this->typeMappers as $typeMapper) {
            if (! $typeMapper->canExtendTypeForName($typeName, $type)) {
                continue;
            }

            self::expectTypeExtender($typeMapper);
            $typeMapper->extendTypeForName($typeName, $type);
        }
    }

    /**
     * Returns true if this type mapper can decorate an existing input type for the $typeName GraphQL input type
     */
    public function canDecorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): bool
    {
        foreach ($this->typeMappers as $typeMapper) {
            if ($typeMapper->canDecorateInputTypeForName($typeName, $type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decorates the existing GraphQL input type that is mapped to the $typeName GraphQL input type.
     *
     * @param ResolvableMutableInputInterface&InputObjectType $type
     */
    public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
    {
        foreach ($this->typeMappers as $typeMapper) {
            if (! $typeMapper->canDecorateInputTypeForName($typeName, $type)) {
                continue;
            }

            self::expectTypeExtender($typeMapper);
            $typeMapper->decorateInputTypeForName($typeName, $type);
        }
    }

    /** @param MutableObjectType|MutableInterfaceType $type */
    private function expectListedClass(int $position, string $className, MutableInterface $type): void
    {
        if (array_key_exists($position, $this->listedClasses)) {
            if ($this->listedClasses[$position] === null || isset($this->listedClasses[$position][$className])) {
                return;
            }
        }

        $typeMapper = $this->typeMappers[$position];
        // GraphQLite 9 changes the first two itself, and a nested composite checks its own mappers.
        if ($typeMapper instanceof ClassFinderTypeMapper || $typeMapper instanceof PorpaginasTypeMapper || $typeMapper instanceof self) {
            $this->listedClasses[$position] = null;

            return;
        }

        $this->listedClasses[$position] = array_flip($typeMapper->getSupportedClasses());
        if (isset($this->listedClasses[$position][$className])) {
            return;
        }

        if ($this->isTypeOfListedParent($position, $className, $type)) {
            return;
        }

        $this->listedClasses[$position] = null;
        Deprecation::once(sprintf(
            '%s maps %s but does not list it in getSupportedClasses(). GraphQLite 9 only asks a type mapper about the classes '
            . 'it lists. List it, or map it with a root type mapper (SchemaFactory::addRootTypeMapperFactory()).',
            get_debug_type($typeMapper),
            $className,
        ));
    }

    /**
     * Whether the closest parent the mapper lists, which GraphQLite 9 uses for the class, has the same type
     *
     * @param MutableObjectType|MutableInterfaceType $type
     */
    private function isTypeOfListedParent(int $position, string $className, MutableInterface $type): bool
    {
        do {
            $className = get_parent_class($className);
        } while ($className !== false && ! isset($this->listedClasses[$position][$className]));

        try {
            return $className !== false && $this->typeMappers[$position]->mapClassToType($className, null)->name === $type->name;
        } catch (Throwable) {
            // Only this check asks for the type of the parent, so a mapper that cannot give it still works.
            return false;
        }
    }

    private static function expectTypeExtender(TypeMapperInterface $typeMapper): void
    {
        if ($typeMapper instanceof TypeExtenderInterface) {
            return;
        }

        Deprecation::once(sprintf(
            '%s extends or decorates types without implementing %s. GraphQLite 9 only asks mappers that do, and no longer '
            . 'calls canExtendTypeForClass(), canExtendTypeForName() or canDecorateInputTypeForName() first.',
            get_debug_type($typeMapper),
            TypeExtenderInterface::class,
        ));
    }
}
