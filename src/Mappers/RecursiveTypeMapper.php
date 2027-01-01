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
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\NamingStrategyInterface;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\InterfaceFromObjectType;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ObjectFromInterfaceType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use TheCodingMachine\GraphQLite\Utils\UncalledMethods;
use Throwable;
use TypeError;

use function array_filter;
use function array_flip;
use function array_reverse;
use function assert;
use function class_implements;
use function get_parent_class;
use function interface_exists;

/**
 * This class wraps a TypeMapperInterface into a RecursiveTypeMapperInterface.
 * While the wrapped class does only tests one given class, the recursive type mapper
 * tests the class and all its parents.
 */
class RecursiveTypeMapper implements RecursiveTypeMapperInterface
{
    /** @var array<int,class-string> The list that $supportedClassKeys and $hierarchy are made from */
    private array $supportedClasses = [];

    /** @var array<class-string,int> */
    private array $supportedClassKeys = [];

    /**
     * The mapped classes with a mapped class below them, and the mapped PHP interfaces that a mapped class implements
     *
     * @var array{extended: array<class-string,true>, implemented: array<class-string,true>}|null
     */
    private array|null $hierarchy = null;

    /** @var array<string,MutableObjectType|MutableInterfaceType> Key: FQCN */
    private array $classToTypeCache = [];

    /** @var array<string,InputObjectType&ResolvableMutableInputInterface> Key: FQCN */
    private array $classToInputTypeCache = [];

    /** @var array<string,InterfaceFromObjectType|ObjectFromInterfaceType> Key: the name of the type each was generated from */
    private array $generatedTypes = [];

    /** @var array<string, class-string> An array mapping a GraphQL interface name to the PHP class name that triggered its generation. */
    private array|null $interfaceToClassNameMap = null;

    /** @param CacheInterface|null $cache Null in dev mode, because what it stores is never compared with the classes */
    public function __construct(
        private TypeMapperInterface $typeMapper,
        private NamingStrategyInterface $namingStrategy,
        private CacheInterface|null $cache,
        private TypeRegistry $typeRegistry,
    ) {
        UncalledMethods::refuseInTypeMapper($typeMapper);
    }

    private function readSupportedClasses(): void
    {
        // Compared each time, because a type mapper added later brings more classes; the same array compares at once
        $supportedClasses = $this->typeMapper->getSupportedClasses();
        if ($supportedClasses === $this->supportedClasses) {
            return;
        }

        $this->supportedClasses = $supportedClasses;
        $this->supportedClassKeys = array_flip($supportedClasses);
        $this->hierarchy = null;
    }

    /** Whether the class has an output type of its own */
    private function isMapped(string $className): bool
    {
        $this->readSupportedClasses();

        return isset($this->supportedClassKeys[$className]);
    }

    /** @return array{extended: array<class-string,true>, implemented: array<class-string,true>} */
    private function getHierarchy(): array
    {
        $this->readSupportedClasses();
        if ($this->hierarchy !== null) {
            return $this->hierarchy;
        }

        $extended = [];
        $implemented = [];
        foreach ($this->supportedClasses as $className) {
            // In a variable, because Psalm takes $className for any string after a condition that calls the function
            $isInterface = interface_exists($className);
            if ($isInterface) {
                continue;
            }

            /** @var class-string $interfaceName */
            foreach (class_implements($className) ?: [] as $interfaceName) {
                if (! $this->isMapped($interfaceName)) {
                    continue;
                }

                $implemented[$interfaceName] = true;
            }

            $parentClassName = get_parent_class($className);
            $mappedParentClassName = $parentClassName === false ? null : $this->findClosestMatchingParent($parentClassName);
            if ($mappedParentClassName === null) {
                continue;
            }

            $extended[$mappedParentClassName] = true;
        }

        return $this->hierarchy = ['extended' => $extended, 'implemented' => $implemented];
    }

    /**
     * Registers, extends or decorates, and freezes a type
     *
     * A type that is already registered is left as it is: it is finished, or being finished further up the stack.
     *
     * @param NamedType&Type&((InputObjectType&ResolvableMutableInputInterface)|MutableObjectType|MutableInterfaceType) $type
     * @param class-string|null $className The class that maps to the type, or null for a type found by its name
     *
     * @throws CannotMapTypeExceptionInterface
     */
    private function complete(NamedType&Type $type, string|null $className = null): void
    {
        if ($this->typeRegistry->hasType($type->name)) {
            if ($this->typeRegistry->getType($type->name) !== $type) {
                throw new RuntimeException('Cached type in registry is not the type returned by type mapper.');
            }

            return;
        }

        $this->typeRegistry->registerType($type);
        $savepoint = self::savepoint($type);

        try {
            if ($type instanceof MutableObjectType || $type instanceof MutableInterfaceType) {
                $className ??= $this->findClassWithDefaultType($type);
                if ($className !== null) {
                    // Before the extensions, which may ask for the type of this class
                    $this->classToTypeCache[$className] = $type;
                }
                $this->extendType($className, $type);
                $type->freeze();
            } elseif ($type instanceof ResolvableMutableInputInterface) {
                if ($className !== null) {
                    $this->classToInputTypeCache[$className] = $type;
                }
                if ($this->typeMapper instanceof TypeExtenderInterface) {
                    $this->typeMapper->decorateInputTypeForName($type->name, $type);
                }
                $type->freeze();
            }
        } catch (Throwable $e) {
            $this->forget($type, $savepoint);

            throw $e;
        }
    }

    /** Returns what drops the fields and decorators added to the type after this call */
    private static function savepoint(NamedType&Type $type): Closure
    {
        return $type instanceof MutableObjectType || $type instanceof MutableInterfaceType || $type instanceof MutableInputObjectType
            ? $type->savepoint()
            : static function (): void {
            };
    }

    /**
     * Forgets a type that could not be extended or decorated, which would stay unfrozen for everyone who asks for it later
     *
     * @param Closure(): void $savepoint Drops what was added, because the type mapper may hand out the same object again
     */
    private function forget(NamedType&Type $type, Closure $savepoint): void
    {
        $savepoint();
        $this->typeRegistry->unregisterType($type->name());
        if (isset($this->generatedTypes[$type->name()])) {
            $this->typeRegistry->unregisterType($this->generatedTypes[$type->name()]->name);
            unset($this->generatedTypes[$type->name()]);
        }

        $isKept = static fn (Type $cached): bool => $cached !== $type;
        $this->classToTypeCache = array_filter($this->classToTypeCache, $isKept);
        $this->classToInputTypeCache = array_filter($this->classToInputTypeCache, $isKept);
    }

    /**
     * Adds the fields of the extensions of the class, then those of the extensions of the name
     *
     * @param class-string|null $className The class whose default type this is
     *
     * @throws CannotMapTypeExceptionInterface
     */
    private function extendType(string|null $className, MutableObjectType|MutableInterfaceType $type): void
    {
        if (! $this->typeMapper instanceof TypeExtenderInterface) {
            return;
        }

        $classes = [];
        // Up to a parent with a type of its own, whose fields are inherited
        while ($className !== null) {
            $classes[] = $className;
            $parentClassName = get_parent_class($className);
            $className = $parentClassName === false || $this->isMapped($parentClassName) ? null : $parentClassName;
        }

        // Let's apply extenders from the most basic type.
        foreach (array_reverse($classes) as $class) {
            $this->typeMapper->extendTypeForClass($class, $type);
        }

        $this->typeMapper->extendTypeForName($type->name, $type);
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
     * Returns a map mapping GraphQL interface names to the PHP class name of the object creating this interface.
     * The map may come from the cache.
     *
     * @return array<string, class-string>
     */
    private function getInterfaceToClassNameMap(): array
    {
        if ($this->interfaceToClassNameMap === null) {
            $key = 'recursiveTypeMapper_interfaceToClassNameMap';
            $map = $this->cache?->get($key);
            if ($map === null) {
                $map = [];
                foreach ($this->getHierarchy()['extended'] as $className => $isExtended) {
                    $map[$this->mapClassToInterfaceOrType($className)->name()] = $className;
                }
                $this->cache?->set($key, $map);
            }
            $this->interfaceToClassNameMap = $map;
        }

        return $this->interfaceToClassNameMap;
    }

    /**
     * Returns the closest parent that can be mapped, or null if nothing can be matched.
     *
     * @param class-string $className
     *
     * @return class-string|null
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
     * @param class-string $className
     *
     * @return InterfaceType[]
     */
    public function findInterfaces(string $className): array
    {
        $interfaces = [];

        $interfaceNames = class_implements($className);
        /** @var class-string $interface */
        foreach ($interfaceNames === false ? [] : $interfaceNames as $interface) {
            if (! $this->isMapped($interface)) {
                continue;
            }

            $interfaceType = $this->mapClassToType($interface);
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
     * Returns the output type of the class or of its closest mapped parent; a PHP interface has an interface type.
     *
     * @param class-string $className
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToType(string $className): MutableObjectType|MutableInterfaceType
    {
        if (isset($this->classToTypeCache[$className])) {
            return $this->classToTypeCache[$className];
        }

        $closestClassName = $this->findClosestMatchingParent($className)
            ?? throw CannotMapTypeException::createForType($className);
        $type = $this->typeMapper->mapClassToType($closestClassName)
            ?? throw CannotMapTypeException::createForType($closestClassName);

        $this->complete($type, $closestClassName);

        return $this->classToTypeCache[$className] = $type;
    }

    /**
     * Returns the object type to resolve a value of this class to.
     *
     * A value without a type gets one generated from the interface, unless other classes that implement it have a type.
     *
     * @param class-string $className
     * @param MutableInterfaceType|null $interface The type the field declares, when that is an interface
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToObjectType(string $className, MutableInterfaceType|null $interface = null): MutableObjectType
    {
        $type = $this->findClosestMatchingParent($className) === null
            ? $interface ?? throw CannotMapTypeException::createForType($className)
            : $this->mapClassToType($className);
        if ($type instanceof MutableObjectType) {
            return $type;
        }

        $interfaceName = $type->getMappedClassName();
        if ($interfaceName !== null && isset($this->getHierarchy()['implemented'][$interfaceName])) {
            throw CannotMapTypeException::createForUntypedImplementation($className, $type->name);
        }

        return $this->generateObjectType($type);
    }

    private function generateObjectType(MutableInterfaceType $interface): MutableObjectType
    {
        $typeName = $this->namingStrategy->getConcreteNameFromInterfaceName($interface->name);
        if ($this->typeRegistry->hasType($typeName)) {
            $registeredType = $this->typeRegistry->getMutableObjectType($typeName);
            $className = $this->findClassWithDefaultType($registeredType);
            if ($className !== null) {
                throw DuplicateMappingException::createForTypeName($typeName, $interface->getMappedClassName() ?? $interface->name, $className);
            }

            return $registeredType;
        }

        $objectType = new ObjectFromInterfaceType($typeName, $interface);
        $objectType->freeze();
        $this->typeRegistry->registerType($objectType);

        return $this->generatedTypes[$interface->name] = $objectType;
    }

    /**
     * Returns the type of a field that returns this class: an interface when another mapped class extends it.
     *
     * @param class-string $className
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInterfaceOrType(string $className): OutputType&Type&NamedType
    {
        $type = $this->mapClassToType($className);
        $closestClassName = $this->findClosestMatchingParent($className);
        if ($type instanceof MutableInterfaceType || $closestClassName === null || ! isset($this->getHierarchy()['extended'][$closestClassName])) {
            return $type;
        }

        if (! isset($this->generatedTypes[$type->name])) {
            $interface = new InterfaceFromObjectType($this->namingStrategy->getInterfaceNameFromConcreteName($type->name), $type, $this);
            $this->typeRegistry->registerType($interface);
            $this->generatedTypes[$type->name] = $interface;
        }

        return $this->generatedTypes[$type->name];
    }

    /**
     * Maps a PHP fully qualified class name to a GraphQL input type.
     *
     * @param class-string $className
     *
     * @return InputObjectType&ResolvableMutableInputInterface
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

        $this->complete($type, $className);

        return $type;
    }

    /**
     * Returns the type of every class with an output type, by class, so that introspection can list them.
     *
     * @return array<string, Type&NamedType>
     */
    public function getOutputTypes(): array
    {
        $types = [];
        $typeNames = [];
        foreach ($this->typeMapper->getSupportedClasses() as $supportedClass) {
            $refClass = new ReflectionClass($supportedClass);
            if (AttributeReader::first($refClass, Input::class) !== null) {
                $type = $this->mapClassToInputType($supportedClass);
            } elseif (isset($this->getHierarchy()['implemented'][$supportedClass])) {
                $type = $this->mapClassToType($supportedClass);
            } else {
                // For a PHP interface that is the type generated from it, which leads to the interface type
                $type = $this->mapClassToObjectType($supportedClass);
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
     * Returns a GraphQL type by name (can be either an input or output type)
     *
     * @param string $typeName The name of the GraphQL type
     *
     * @return (NamedType&Type&InputType)|(NamedType&Type&OutputType)
     */
    public function mapNameToType(string $typeName): Type&NamedType
    {
        if ($this->typeRegistry->hasType($typeName)) {
            return $this->typeRegistry->getType($typeName);
        }

        $type = $this->typeMapper->mapNameToType($typeName);
        if ($type !== null) {
            $this->complete($type);

            return $type;
        }

        // Maybe the type is an interface?
        $interfaceToClassNameMap = $this->getInterfaceToClassNameMap();
        if (isset($interfaceToClassNameMap[$typeName])) {
            return $this->mapClassToInterfaceOrType($interfaceToClassNameMap[$typeName]);
        }

        throw TypeNotFoundException::createError($typeName);
    }

    public function isExtendable(string $typeName): bool
    {
        return $this->typeMapper instanceof CompositeTypeMapper
            ? $this->typeMapper->isExtendable($typeName)
            : $this->typeMapper->mapNameToType($typeName) instanceof MutableInterface;
    }
}
