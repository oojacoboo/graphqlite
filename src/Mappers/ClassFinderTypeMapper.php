<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\Type;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Annotations\Decorate;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\ClassNotFoundException;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Type as TypeAnnotation;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\InputTypeGenerator;
use TheCodingMachine\GraphQLite\InputTypeUtils;
use TheCodingMachine\GraphQLite\NamingStrategyInterface;
use TheCodingMachine\GraphQLite\TypeGenerator;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use Throwable;

use function array_key_first;
use function assert;
use function class_exists;
use function interface_exists;

/**
 * Analyzes classes and uses the @Type annotation to find the types automatically.
 */
class ClassFinderTypeMapper implements TypeMapperInterface, TypeExtenderInterface
{
    private GlobTypeMapperCache|null $globTypeMapperCache = null;
    private GlobExtendTypeMapperCache|null $typeExtensions = null;

    public function __construct(
        private readonly ClassFinder $classFinder,
        private readonly TypeGenerator $typeGenerator,
        private readonly InputTypeGenerator $inputTypeGenerator,
        private readonly InputTypeUtils $inputTypeUtils,
        private readonly ContainerInterface $container,
        private readonly NamingStrategyInterface $namingStrategy,
        private readonly RecursiveTypeMapperInterface $recursiveTypeMapper,
        private readonly ClassFinderComputedCache $classFinderComputedCache,
    )
    {
    }

    /**
     * Returns an object mapping all types.
     */
    private function getMaps(): GlobTypeMapperCache
    {
        $this->globTypeMapperCache ??= $this->classFinderComputedCache->compute(
            $this->classFinder,
            'classToTypesAndInputs',
            function (ReflectionClass $refClass): GlobAnnotationsCache|null {
                if ($refClass->isEnum()) {
                    return null;
                }

                $className = $refClass->getName();
                $type = AttributeReader::first($refClass, TypeAnnotation::class);
                $typeClassName = $type === null ? null : self::getTypeClass($type, $refClass);
                $typeName = $type === null ? null : $this->namingStrategy->getOutputTypeName($className, $type);

                $inputs = [];
                foreach (AttributeReader::all($refClass, Input::class) as $input) {
                    $inputName = $this->namingStrategy->getInputTypeName($className, $input);
                    if (isset($inputs[$inputName])) {
                        throw DuplicateMappingException::createForTwoInputs($inputName, $className, $className);
                    }

                    $inputs[$inputName] = [$input->isDefault(), $input->getDescription()];
                }

                $factories = [];
                $decorators = [];
                $isAbstract = $refClass->isAbstract();
                foreach ($refClass->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                    if ($isAbstract && ! $method->isStatic()) {
                        continue;
                    }

                    $factory = AttributeReader::first($method, Factory::class);
                    if ($factory !== null) {
                        $factories[$method->getName()] = [
                            ...$this->inputTypeUtils->getInputTypeNameAndClassName($method),
                            $factory->isDefault(),
                        ];
                    }

                    $decorator = AttributeReader::first($method, Decorate::class);
                    if ($decorator === null) {
                        continue;
                    }

                    $decorators[$method->getName()] = $decorator->getInputTypeName();
                }

                if ($type === null && $inputs === [] && $factories === [] && $decorators === []) {
                    return null;
                }

                return new GlobAnnotationsCache(
                    sourceClass: $className,
                    typeClassName: $typeClassName,
                    typeName: $typeName,
                    isDefaultType: $type?->isDefault() ?? false,
                    factories: $factories,
                    decorators: $decorators,
                    inputs: $inputs,
                );
            },
            GlobTypeMapperCache::fromAnnotations(...),
        );

        return $this->globTypeMapperCache;
    }

    /**
     * The class that a type describes
     *
     * @param ReflectionClass<object> $refClass The class that has the attribute
     *
     * @return class-string<object>
     */
    private static function getTypeClass(TypeAnnotation $type, ReflectionClass $refClass): string
    {
        $className = $type->getClass();
        if ($className !== null) {
            self::assertClassExists($className, 'Type', $refClass);

            return $className;
        }

        if ($refClass->isInterface() && ! $type->isDefault()) {
            throw new GraphQLRuntimeException('Problem in attribute #[Type] for interface "' . $refClass->getName() . '": you cannot use the default="false" attribute on interfaces');
        }

        return $refClass->getName();
    }

    /** @param ReflectionClass<object> $refClass The class that has the attribute */
    private static function assertClassExists(string $className, string $attribute, ReflectionClass $refClass): void
    {
        if (! class_exists($className) && ! interface_exists($className)) {
            throw ClassNotFoundException::inAttribute($className, $attribute, $refClass->getName());
        }
    }

    /** @throws CannotMapTypeExceptionInterface */
    private function getTypeExtensions(): GlobExtendTypeMapperCache
    {
        if ($this->typeExtensions !== null) {
            return $this->typeExtensions;
        }

        try {
            return $this->typeExtensions = $this->classFinderComputedCache->compute(
                $this->classFinder,
                // Not a key of 8.x, whose entries mean something else, so that an extension that guards a field could be lost
                'typeExtensions',
                static function (ReflectionClass $refClass): GlobExtendAnnotationsCache|null {
                    // Enum's are not types
                    $extendType = $refClass->isEnum() ? null : AttributeReader::first($refClass, ExtendType::class);
                    if ($extendType === null) {
                        return null;
                    }

                    $className = $extendType->getClass();
                    if ($className !== null) {
                        self::assertClassExists($className, 'ExtendType', $refClass);
                    }

                    return new GlobExtendAnnotationsCache($refClass->getName(), $className, $extendType->getName());
                },
                function (array $entries): GlobExtendTypeMapperCache {
                    // Before the targets are checked, because mapping one of them asks for this list
                    $typeExtensions = $this->typeExtensions = GlobExtendTypeMapperCache::fromAnnotations($entries);
                    // Before the list is cached, because the next request would leave out a refused extension without a word
                    $this->assertTypesCanBeExtended($typeExtensions);

                    return $typeExtensions;
                },
            );
        } catch (Throwable $e) {
            $this->typeExtensions = null;

            throw $e;
        }
    }

    /** @throws CannotMapTypeExceptionInterface */
    private function assertTypesCanBeExtended(GlobExtendTypeMapperCache $typeExtensions): void
    {
        /** @var class-string<object> $className */
        foreach ($typeExtensions->getExtensionsByClass() as $className => $extendingClasses) {
            if ($this->recursiveTypeMapper->findClosestMatchingParent($className) !== null) {
                continue;
            }

            $exception = CannotMapTypeException::createForType($className);
            $exception->addExtendTypeInfo(...$this->readExtendType($extendingClasses));

            throw $exception;
        }

        foreach ($typeExtensions->getExtensionsByName() as $typeName => $extendingClasses) {
            // Mapping the name comes last, because it finishes the type, which makes its extensions
            if (
                $this->isExtendable($typeName)
                || $this->recursiveTypeMapper->isExtendable($typeName)
                || $this->recursiveTypeMapper->mapNameToType($typeName) instanceof MutableInterface
            ) {
                continue;
            }

            [$extendingClass, $extendType] = $this->readExtendType($extendingClasses);

            throw CannotMapTypeException::extendTypeWithBadTargetedClass($extendingClass->getName(), $extendType);
        }
    }

    /**
     * @param array<string,string> $extendingClasses
     *
     * @return array{ReflectionClass<object>, ExtendType} The first class, and its attribute
     */
    private function readExtendType(array $extendingClasses): array
    {
        /** @var class-string<object> $extendingClassName */
        $extendingClassName = array_key_first($extendingClasses);
        $extendingClass = new ReflectionClass($extendingClassName);
        $extendType = AttributeReader::first($extendingClass, ExtendType::class);
        assert($extendType !== null);

        return [$extendingClass, $extendType];
    }

    /** @return array<int,class-string<object>> */
    public function getSupportedClasses(): array
    {
        return $this->getMaps()->getSupportedClasses();
    }

    /**
     * @param class-string<object> $className
     *
     * @return MutableObjectType|MutableInterfaceType|null
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToType(string $className): MutableInterface|null
    {
        $typeClassName = $this->getMaps()->getTypeByObjectClass($className);

        return $typeClassName === null ? null : $this->typeGenerator->mapAnnotatedObject($typeClassName);
    }

    /**
     * @param class-string<object> $className
     *
     * @return (ResolvableMutableInputInterface&InputObjectType)|null
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface|null
    {
        $factory = $this->getMaps()->getFactoryByObjectClass($className);
        if ($factory !== null) {
            return $this->inputTypeGenerator->mapFactoryMethod($factory[0], $factory[1], $this->container);
        }

        $input = $this->getMaps()->getInputByObjectClass($className);
        if ($input !== null) {
            [$className, $typeName, $description] = $input;

            return $this->inputTypeGenerator->mapInput($className, $typeName, $description);
        }

        return null;
    }

    /**
     * @return (NamedType&Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType|MutableInterfaceType))|null
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws ReflectionException
     */
    public function mapNameToType(string $typeName): (Type&NamedType)|null
    {
        $typeClassName = $this->getMaps()->getTypeByGraphQLTypeName($typeName);
        if ($typeClassName !== null) {
            return $this->typeGenerator->mapAnnotatedObject($typeClassName);
        }

        $factory = $this->getMaps()->getFactoryByGraphQLInputTypeName($typeName);
        if ($factory !== null) {
            return $this->inputTypeGenerator->mapFactoryMethod($factory[0], $factory[1], $this->container);
        }

        $input = $this->getMaps()->getInputByGraphQLInputTypeName($typeName);
        if ($input !== null) {
            [$className, $description] = $input;

            return $this->inputTypeGenerator->mapInput($className, $typeName, $description);
        }

        return null;
    }

    /**
     * Whether a class found here declares an output type with this name
     *
     * @internal
     */
    public function isExtendable(string $typeName): bool
    {
        return $this->getMaps()->getTypeByGraphQLTypeName($typeName) !== null;
    }

    /**
     * @param class-string<object> $className
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function extendTypeForClass(string $className, MutableInterface $type): void
    {
        foreach ($this->getTypeExtensions()->getExtendTypesByObjectClass($className) ?? [] as $extendingClass) {
            $this->typeGenerator->extendAnnotatedObject($this->container->get($extendingClass), $type);
        }
    }

    /**
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function extendTypeForName(string $typeName, MutableInterface $type): void
    {
        foreach ($this->getTypeExtensions()->getExtendTypesByGraphQLTypeName($typeName) ?? [] as $extendingClass) {
            $this->typeGenerator->extendAnnotatedObject($this->container->get($extendingClass), $type);
        }
    }

    /** @param ResolvableMutableInputInterface&InputObjectType $type */
    public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
    {
        foreach ($this->getMaps()->getDecorateByGraphQLInputTypeName($typeName) ?? [] as [$className, $methodName]) {
            $this->inputTypeGenerator->decorateInputType($className, $methodName, $type, $this->container);
        }
    }
}
