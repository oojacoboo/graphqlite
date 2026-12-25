<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use Closure;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use RuntimeException;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\NamingStrategyInterface;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\InterfaceFromObjectType;
use TheCodingMachine\GraphQLite\Types\MutableInputInterface;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ObjectFromInterfaceType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use Throwable;
use TypeError;

use function array_filter;
use function array_flip;
use function array_reverse;
use function assert;
use function class_implements;
use function get_parent_class;
use function in_array;
use function interface_exists;
use function is_subclass_of;

/**
 * This class wraps a TypeMapperInterface into a RecursiveTypeMapperInterface.
 * While the wrapped class does only tests one given class, the recursive type mapper
 * tests the class and all its parents.
 */
class RecursiveTypeMapper implements RecursiveTypeMapperInterface
{
    private const INTERFACE_MAP_CACHE_KEY = 'recursiveTypeMapper_interfaceToClassNameMap';

    /**
     * An array mapping a class name to the MappedClass instance (useful to know if the class has children)
     *
     * @var array<class-string,MappedClass>
     */
    private array $mappedClasses = [];

    private bool $isClassTreeBuilt = false;

    /**
     * An array of interfaces OR object types if no interface matching.
     *
     * @var array<string,OutputType&Type&NamedType&(InterfaceType|MutableObjectType)>
     */
    private array $interfaces = [];

    /** @var array<string,MutableObjectType> Key: FQCN */
    private array $classToTypeCache = [];

    /** @var array<string,InputObjectType&ResolvableMutableInputInterface> Key: FQCN */
    private array $classToInputTypeCache = [];

    /** @var array<string, class-string<object>> An array mapping a GraphQL interface name to the PHP class name that triggered its generation. */
    private array|null $interfaceToClassNameMap = null;

    /** @var array<string, bool> Key: a PHP interface, value: whether a mapped class implements it */
    private array $mappedImplementations = [];

    /** @var array<int,class-string<object>> The list that $supportedClassKeys was made from */
    private array $supportedClasses = [];

    /** @var array<class-string<object>,int> */
    private array $supportedClassKeys = [];

    public function __construct(
        private TypeMapperInterface $typeMapper,
        private NamingStrategyInterface $namingStrategy,
        private CacheInterface $cache,
        private TypeRegistry $typeRegistry,
        private AnnotationReader $annotationReader,
    ) {
    }

    /** Whether the class has an output type of its own */
    private function isMapped(string $className): bool
    {
        // Compared each time, because a type mapper added later brings more classes; the same array compares at once
        $supportedClasses = $this->typeMapper->getSupportedClasses();
        if ($supportedClasses !== $this->supportedClasses) {
            $this->supportedClassKeys = array_flip($supportedClasses);
            $this->supportedClasses = $supportedClasses;
        }

        return isset($this->supportedClassKeys[$className]);
    }

    /** @return array<class-string,MappedClass> */
    private function getClassTree(): array
    {
        if (! $this->isClassTreeBuilt) {
            $this->isClassTreeBuilt = true;
            try {
                $supportedClasses = array_flip($this->typeMapper->getSupportedClasses());
                foreach ($supportedClasses as $supportedClass => $foo) {
                    $this->getMappedClass($supportedClass, $supportedClasses);
                }
            } catch (Throwable $e) {
                // Without its child classes a class has no interface, and its own field answers for the guarded one of a child
                $this->isClassTreeBuilt = false;
                $this->mappedClasses = [];

                throw $e;
            }
        }

        return $this->mappedClasses;
    }

    /**
     * @param array<string,int> $supportedClasses A list of classes or interfaces that will map to a type
     * @phpstan-param class-string<object> $className
     */
    private function getMappedClass(string $className, array $supportedClasses): MappedClass
    {
        if (! isset($this->mappedClasses[$className])) {
            $mappedClass = new MappedClass(/*$className*/);
            $this->mappedClasses[$className] = $mappedClass;
            $parentClassName = $className;
            /** @phpstan-var class-string<object> $interfaceName */
            foreach (class_implements($className) ?: [] as $interfaceName) {
                if (! isset($supportedClasses[$interfaceName])) {
                    continue;
                }

                if (! isset($this->mappedClasses[$interfaceName])) {
                    $this->mappedClasses[$interfaceName] = new MappedClass();
                }
                $this->mappedClasses[$interfaceName]->addChild($mappedClass);
            }
            while ($parentClassName = get_parent_class($parentClassName)) {
                if (isset($supportedClasses[$parentClassName])) {
                    $parentMappedClass = $this->getMappedClass($parentClassName, $supportedClasses);
                    //$mappedClass->setParent($parentMappedClass);
                    $parentMappedClass->addChild($mappedClass);
                    break;
                }
            }
        }

        return $this->mappedClasses[$className];
    }

    /**
     * Extends a type using available type extenders.
     *
     * @param class-string<object> $className
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws CannotMapTypeExceptionInterface
     */
    private function extendType(string $className, MutableInterface $type): void
    {
        if (! $this->typeMapper instanceof TypeExtenderInterface) {
            return;
        }

        $classes = [];
        // Let's find all the extended types, but only up to a valid type (since inheritance will then be used to bundle the extendtype)
        do {
            $classes[] = $className;
            $className = get_parent_class($className);
        } while ($className !== false && ! $this->isMapped($className));

        // Let's apply extenders from the most basic type.
        $classes = array_reverse($classes);
        foreach ($classes as $class) {
            $this->typeMapper->extendTypeForClass($class, $type);
        }
    }

    /** Returns what drops everything added to the type from now on; its mapper may hand out the same object again */
    private static function savepoint(Type&NamedType $type): Closure
    {
        return $type instanceof MutableObjectType || $type instanceof MutableInterfaceType || $type instanceof MutableInputObjectType
            ? $type->savepoint()
            : static fn () => null;
    }

    /** Forgets a type that could not be extended or decorated, which would stay unfrozen for everyone who asks for it later */
    private function unregisterType(Type&NamedType $type, Closure $savepoint): void
    {
        $savepoint();
        $forgotten = [$type];
        $this->typeRegistry->unregisterType($type->name());

        if ($type instanceof MutableInterfaceType) {
            $objectTypeName = $this->namingStrategy->getConcreteNameFromInterfaceName($type->name);
            if ($this->typeRegistry->hasType($objectTypeName)) {
                $forgotten[] = $this->typeRegistry->getType($objectTypeName);
                $this->typeRegistry->unregisterType($objectTypeName);
            }
        }

        $isKept = static fn (Type $cached): bool => ! in_array($cached, $forgotten, true);
        $this->classToTypeCache = array_filter($this->classToTypeCache, $isKept);
        $this->interfaces = array_filter($this->interfaces, $isKept);
        $this->classToInputTypeCache = array_filter($this->classToInputTypeCache, $isKept);
    }

    /**
     * Returns the class that maps to this very type, or null if the type is only reachable by its name.
     *
     * @return class-string|null
     */
    private function findClassWithDefaultType(MutableObjectType|MutableInterfaceType $type): string|null
    {
        $className = $type->getMappedClassName();
        if ($className === null || ! $this->isMapped($className)) {
            return null;
        }

        return $this->typeMapper->mapClassToType($className) === $type ? $className : null;
    }

    /**
     * Build a map mapping GraphQL interface names to the PHP class name of the object creating this interface.
     *
     * @return array<string, class-string<object>>
     */
    private function buildInterfaceToClassNameMap(): array
    {
        $map              = [];
        $supportedClasses = $this->getClassTree();
        foreach ($supportedClasses as $className => $mappedClass) {
            if (empty($mappedClass->getChildren())) {
                continue;
            }

            $objectType          = $this->mapClassToType($className);
            $interfaceName       = $this->namingStrategy->getInterfaceNameFromConcreteName($objectType->name);
            $map[$interfaceName] = $className;
        }

        return $map;
    }

    /**
     * Returns a map mapping GraphQL interface names to the PHP class name of the object creating this interface.
     * The map may come from the cache.
     *
     * @return array<string, class-string<object>>
     */
    private function getInterfaceToClassNameMap(): array
    {
        if ($this->interfaceToClassNameMap === null) {
            $key = self::INTERFACE_MAP_CACHE_KEY;
            $this->interfaceToClassNameMap = $this->cache->get($key);
            if ($this->interfaceToClassNameMap === null) {
                $this->interfaceToClassNameMap = $this->buildInterfaceToClassNameMap();
                $this->cache->set($key, $this->interfaceToClassNameMap);
            }
        }

        return $this->interfaceToClassNameMap;
    }

    /**
     * Whether a class with a GraphQL type implements the PHP interface; another interface below it does not count.
     *
     * @internal
     */
    public function hasMappedImplementation(string $interfaceName): bool
    {
        return $this->mappedImplementations[$interfaceName] ??= $this->findMappedImplementation($interfaceName);
    }

    private function findMappedImplementation(string $interfaceName): bool
    {
        // The cached map saves loading every class when nothing is mapped below the interface. It is not built here,
        // because that maps types.
        $map = $this->interfaceToClassNameMap ?? $this->cache->get(self::INTERFACE_MAP_CACHE_KEY);
        if ($map !== null && ! in_array($interfaceName, $map, true)) {
            return false;
        }

        foreach ($this->typeMapper->getSupportedClasses() as $className) {
            try {
                if (is_subclass_of($className, $interfaceName) && ! interface_exists($className)) {
                    return true;
                }
            } catch (Throwable) {
                // A class that cannot be loaded does not matter to the value being resolved.
            }
        }

        return false;
    }

    /** @deprecated In GraphQLite 9 mapClassToObjectType() replaces it. */
    public function getGeneratedObjectTypeFromInterfaceType(MutableInterfaceType $type): MutableObjectType
    {
        $typeName = $this->namingStrategy->getConcreteNameFromInterfaceName($type->name);
        if ($this->typeRegistry->hasType($typeName)) {
            $registeredType = $this->typeRegistry->getMutableObjectType($typeName);
            // The type of a class implementing the interface would otherwise read its own fields from itself, endlessly.
            $className = $this->findClassWithDefaultType($registeredType);
            if ($className !== null) {
                throw DuplicateMappingException::createForTypeName($typeName, $type->getMappedClassName() ?? $type->name, $className);
            }

            return $registeredType;
        }
        $type = new ObjectFromInterfaceType($typeName, $type);
        $type->freeze();
        $this->typeRegistry->registerType($type);

        return $type;
    }

    /**
     * Returns the closest parent that can be mapped, or null if nothing can be matched.
     *
     * @param class-string<object> $className
     *
     * @return class-string<object>|null
     */
    public function findClosestMatchingParent(string $className): string|null
    {
        do {
            if ($this->isMapped($className)) {
                return $className;
            }
            try {
                $className = get_parent_class($className);
            } catch (TypeError) {
                return null;
            }
        } while ($className);

        return null;
    }

    /**
     * Finds the list of interfaces returned by $className.
     *
     * @param class-string<object> $className
     *
     * @return InterfaceType[]
     */
    public function findInterfaces(string $className): array
    {
        $interfaces = [];

        $implements = class_implements($className);
        foreach ($implements as $interface) {
            if (! $this->isMapped($interface)) {
                continue;
            }

            // Map through RecursiveTypeMapper's pipeline to ensure the interface
            // is registered in the TypeRegistry, extended, and frozen.
            // Calling the underlying typeMapper directly would create an orphaned,
            // unfrozen instance that is never registered in the TypeRegistry.
            $this->mapClassToType($interface);

            // Now retrieve the frozen MutableInterfaceType. TypeGenerator returns
            // the same instance from the TypeRegistry that mapClassToType registered.
            $interfaceType = $this->typeMapper->mapClassToType($interface);

            assert($interfaceType instanceof MutableInterfaceType);
            $interfaces[] = $interfaceType;
        }

        while ($className = $this->findClosestMatchingParent($className)) {
            $type = $this->mapClassToInterfaceOrType($className);
            if ($type instanceof InterfaceType) {
                $interfaces[] = $type;
            }
            $className = get_parent_class($className);
            if ($className === false) {
                break;
            }
        }

        return $interfaces;
    }

    /**
     * Returns true if this type mapper can map the $className FQCN to a GraphQL type.
     *
     * @deprecated Use `findClosestMatchingParent($className) !== null`. Removed in GraphQLite 9.
     *
     * @param class-string<object> $className The class name to look for (this function looks into parent classes if the class does not match a type).
     */
    public function canMapClassToType(string $className): bool
    {
        return $this->findClosestMatchingParent($className) !== null;
    }

    /**
     * Maps a PHP fully qualified class name to a GraphQL type.
     *
     * @param class-string<object> $className The class name to look for (this function looks into parent classes if the class does not match a type)
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToType(string $className): MutableObjectType
    {
        if (isset($this->classToTypeCache[$className])) {
            return $this->classToTypeCache[$className];
        }

        $closestClassName = $this->findClosestMatchingParent($className);
        if ($closestClassName === null) {
            throw CannotMapTypeException::createForType($className);
        }

        $type = $this->typeMapper->mapClassToType($closestClassName)
            ?? throw CannotMapTypeException::createForType($closestClassName);

        // In the event this type was already part of cache, let's not extend it.
        if ($this->typeRegistry->hasType($type->name)) {
            // Already-registered interface: return its concrete companion (as the non-cached path
            // does below), else getMutableObjectType() throws on it.
            if ($type instanceof MutableInterfaceType) {
                return $this->classToTypeCache[$className]
                    ??= $this->getGeneratedObjectTypeFromInterfaceType($type);
            }

            $cachedType = $this->typeRegistry->getMutableObjectType($type->name);
            if ($cachedType !== $type) {
                throw new RuntimeException('Cached type in registry is not the type returned by type mapper.');
            }

            return $type;
        }

        $this->typeRegistry->registerType($type);
        if ($type instanceof MutableObjectType) {
            $this->classToTypeCache[$className] = $type;
        } elseif ($type instanceof MutableInterfaceType) {
            $this->interfaces[$className] = $type;
        } else {
            throw new RuntimeException('Unexpected type'); // @codeCoverageIgnore
        }

        $savepoint = self::savepoint($type);
        try {
            $this->extendType($closestClassName, $type);
        } catch (Throwable $e) {
            $this->unregisterType($type, $savepoint);

            throw $e;
        }

        $type->freeze();

        if ($type instanceof MutableInterfaceType /*&& isset($supportedClasses[$closestClassName]) && ! empty($supportedClasses[$closestClassName]->getChildren())*/) {
            // Let's fix the classToType...
            // Cast as an object
            $type = $this->classToTypeCache[$className] = $this->getGeneratedObjectTypeFromInterfaceType($type);
        }

        return $type;
    }

    /**
     * Maps a PHP fully qualified class name to a GraphQL type. Returns an interface if possible (if the class
     * has children) or returns an output type otherwise.
     *
     * @param class-string<object> $className The exact class name to look for (this function does not look into parent classes).
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInterfaceOrType(string $className): OutputType&Type&NamedType
    {
        $closestClassName = $this->findClosestMatchingParent($className);
        if ($closestClassName === null) {
            throw CannotMapTypeException::createForType($className);
        }
        if (! isset($this->interfaces[$closestClassName])) {
            $objectType = $this->mapClassToType($className);

            $supportedClasses = $this->getClassTree();
            if ($objectType instanceof ObjectFromInterfaceType) {
                $this->interfaces[$closestClassName] = $objectType->getInterfaces()[0];
            } elseif (isset($supportedClasses[$closestClassName]) && ! empty($supportedClasses[$closestClassName]->getChildren())) {
                // Cast as an interface
                $this->interfaces[$closestClassName] = new InterfaceFromObjectType($this->namingStrategy->getInterfaceNameFromConcreteName($objectType->name), $objectType, $this);
                $this->typeRegistry->registerType($this->interfaces[$closestClassName]);
            } else {
                $this->interfaces[$closestClassName] = $objectType;
            }
        }

        return $this->interfaces[$closestClassName];
    }

    /**
     * Returns true if this type mapper can map the $className FQCN to a GraphQL input type.
     *
     * @deprecated Call {@see mapClassToInputType()} and catch {@see CannotMapTypeExceptionInterface}. Removed in
     *     GraphQLite 9.
     *
     * @param class-string<object> $className
     */
    public function canMapClassToInputType(string $className): bool
    {
        Deprecation::removed(
            'RecursiveTypeMapper::canMapClassToInputType()',
            'Call mapClassToInputType() and catch CannotMapTypeExceptionInterface.',
        );

        return $this->typeMapper->mapClassToInputType($className) !== null;
    }

    /**
     * Maps a PHP fully qualified class name to a GraphQL input type.
     *
     * @param class-string<object> $className
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface
    {
        if (isset($this->classToInputTypeCache[$className])) {
            return $this->classToInputTypeCache[$className];
        }

        $type = $this->typeMapper->mapClassToInputType($className)
            ?? throw CannotMapTypeException::createForInputType($className);

        // In the event this type was already part of cache, let's not extend it.
        if ($this->typeRegistry->hasType($type->name)) {
            $cachedType = $this->typeRegistry->getType($type->name);
            if ($cachedType !== $type) {
                throw new RuntimeException('Cached type in registry is not the type returned by type mapper.');
            }

            //if ($cachedType->getStatus() === MutableObjectType::STATUS_FROZEN) {
            return $type;

            //}
        }

        $this->typeRegistry->registerType($type);
        $this->classToInputTypeCache[$className] = $type;

        $savepoint = self::savepoint($type);
        try {
            if ($this->typeMapper instanceof TypeExtenderInterface) {
                $this->typeMapper->decorateInputTypeForName($type->name, $type);
            }
        } catch (Throwable $e) {
            $this->unregisterType($type, $savepoint);

            throw $e;
        }

        $type->freeze();

        return $type;
    }

    /**
     * Returns an array containing all OutputTypes.
     * Needed for introspection because of interfaces.
     *
     * @return array<string, MutableInterface|MutableInputInterface>
     */
    public function getOutputTypes(): array
    {
        $types = [];
        $typeNames = [];
        foreach ($this->typeMapper->getSupportedClasses() as $supportedClass) {
            $refClass = new ReflectionClass($supportedClass);
            if ($this->annotationReader->getInputAnnotations($refClass)) {
                $type = $this->mapClassToInputType($supportedClass);
            } else {
                $type = $this->mapClassToType($supportedClass);
            }

            $types[$supportedClass] = $type;

            if (isset($typeNames[$type->name])) {
                throw DuplicateMappingException::createForTypeName($type->name, $typeNames[$type->name], $supportedClass);
            }
            $typeNames[$type->name] = $supportedClass;
        }

        return $types;
    }

    /**
     * Returns true if this type mapper can map the $typeName GraphQL name to a GraphQL type.
     *
     * @deprecated Call {@see mapNameToType()} and catch {@see TypeNotFoundException}. Removed in GraphQLite 9.
     *
     * @param string $typeName The name of the GraphQL type
     */
    public function canMapNameToType(string $typeName): bool
    {
        Deprecation::removed(
            'RecursiveTypeMapper::canMapNameToType()',
            'Call mapNameToType() and catch TypeNotFoundException.',
        );

        if ($this->typeMapper->mapNameToType($typeName) !== null) {
            return true;
        }

        // Maybe the type is an interface?
        $interfaceToClassNameMap = $this->getInterfaceToClassNameMap();

        return isset($interfaceToClassNameMap[$typeName]);
    }

    /**
     * Returns a GraphQL type by name (can be either an input or output type)
     *
     * @param string $typeName The name of the GraphQL type
     *
     * @return NamedType&Type&(InputType|OutputType)
     */
    public function mapNameToType(string $typeName): Type&NamedType
    {
        if ($this->typeRegistry->hasType($typeName)) {
            return $this->typeRegistry->getType($typeName);
        }

        $type = $this->typeMapper->mapNameToType($typeName);
        if ($type !== null) {
            // @phpstan-ignore-next-line - no idea why this line is here (maybe mapNameToType can register type to TypeRegistry?)
            if ($this->typeRegistry->hasType($typeName)) {
                $cachedType = $this->typeRegistry->getType($typeName);
                if ($cachedType !== $type) {
                    throw new RuntimeException('Cached type in registry is not the type returned by type mapper.');
                }
                if ($cachedType instanceof MutableInterface && $cachedType->getStatus() === MutableInterface::STATUS_FROZEN) {
                    return $type;
                }
            }

            $this->typeRegistry->registerType($type);

            $savepoint = self::savepoint($type);
            try {
                if ($type instanceof MutableObjectType || $type instanceof MutableInterfaceType) {
                    $className = $this->findClassWithDefaultType($type);
                    if ($className !== null) {
                        $this->extendType($className, $type);
                    } elseif ($this->typeMapper instanceof TypeExtenderInterface) {
                        $this->typeMapper->extendTypeForName($typeName, $type);
                    }
                    $type->freeze();
                }
                if ($type instanceof ResolvableMutableInputInterface && $type instanceof InputObjectType) {
                    if ($this->typeMapper instanceof TypeExtenderInterface) {
                        $this->typeMapper->decorateInputTypeForName($typeName, $type);
                    }
                    $type->freeze();
                }
            } catch (Throwable $e) {
                $this->unregisterType($type, $savepoint);

                throw $e;
            }

            return $type;
        }

        // Maybe the type is an interface?
        $interfaceToClassNameMap = $this->getInterfaceToClassNameMap();
        if (isset($interfaceToClassNameMap[$typeName])) {
            $className = $interfaceToClassNameMap[$typeName];

            return $this->mapClassToInterfaceOrType($className);
        }

        throw TypeNotFoundException::createError($typeName);
    }
}
