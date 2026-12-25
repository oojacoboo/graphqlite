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
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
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
use function array_reduce;
use function assert;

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
        private readonly AnnotationReader $annotationReader,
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

                $annotationsCache = new GlobAnnotationsCache(
                    $className = $refClass->getName(),
                );

                $containsAnnotations = false;

                $type = $this->annotationReader->getTypeAnnotation($refClass);
                if ($type !== null) {
                    $typeName = $this->namingStrategy->getOutputTypeName($className, $type);
                    $annotationsCache = $annotationsCache->withType($type->getClass(), $typeName, $type->isDefault());
                    $containsAnnotations = true;
                }

                $inputs = $this->annotationReader->getInputAnnotations($refClass);
                foreach ($inputs as $input) {
                    $inputName = $this->namingStrategy->getInputTypeName($className, $input);
                    $annotationsCache = $annotationsCache->registerInput($inputName, $className, $input);
                    $containsAnnotations = true;
                }

                $isAbstract = $refClass->isAbstract();

                foreach ($refClass->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                    if ($isAbstract && ! $method->isStatic()) {
                        continue;
                    }
                    $factory = $this->annotationReader->getFactoryAnnotation($method);

                    if ($factory !== null) {
                        [$inputName, $className] = $this->inputTypeUtils->getInputTypeNameAndClassName($method);

                        $annotationsCache = $annotationsCache->registerFactory($method->getName(), $inputName, $className, $factory->isDefault(), $refClass->getName());
                        $containsAnnotations = true;
                    }

                    $decorator = $this->annotationReader->getDecorateAnnotation($method);

                    if ($decorator === null) {
                        continue;
                    }

                    $annotationsCache = $annotationsCache->registerDecorator($method->getName(), $decorator->getInputTypeName(), $refClass->getName());
                    $containsAnnotations = true;
                }

                return $containsAnnotations ? $annotationsCache : null;
            },
            static fn (array $entries) => array_reduce($entries, static function (GlobTypeMapperCache $globTypeMapperCache, GlobAnnotationsCache|null $annotationsCache) {
                if ($annotationsCache === null) {
                    return $globTypeMapperCache;
                }

                $globTypeMapperCache->registerAnnotations($annotationsCache->sourceClass, $annotationsCache);

                return $globTypeMapperCache;
            }, new GlobTypeMapperCache()),
        );

        return $this->globTypeMapperCache;
    }

    /** @throws CannotMapTypeExceptionInterface */
    private function getTypeExtensions(): GlobExtendTypeMapperCache
    {
        if ($this->typeExtensions !== null) {
            return $this->typeExtensions;
        }

        // Before the targets are checked, because mapping one of them asks for this list
        $this->typeExtensions = $this->classFinderComputedCache->compute(
            $this->classFinder,
            // Not a key of 8.x, whose entries mean something else, so that an extension that guards a field could be lost
            'typeExtensions',
            function (ReflectionClass $refClass): GlobExtendAnnotationsCache|null {
                // Enum's are not types
                $extendType = $refClass->isEnum() ? null : $this->annotationReader->getExtendTypeAnnotation($refClass);

                return $extendType === null
                    ? null
                    : new GlobExtendAnnotationsCache($refClass->getName(), $extendType->getClass(), $extendType->getName());
            },
            static fn (array $entries) => array_reduce($entries, static function (GlobExtendTypeMapperCache $extensions, GlobExtendAnnotationsCache|null $entry) {
                if ($entry === null) {
                    return $extensions;
                }

                $extensions->registerAnnotations($entry->sourceClass, $entry);

                return $extensions;
            }, new GlobExtendTypeMapperCache()),
        );

        try {
            $this->assertTypesCanBeExtended($this->typeExtensions);
        } catch (Throwable $e) {
            // The next request would leave out the extension without a word
            $this->typeExtensions = null;

            throw $e;
        }

        return $this->typeExtensions;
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
            // A type of this mapper is not built for the check
            if (
                $this->getMaps()->getTypeByGraphQLTypeName($typeName) !== null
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
        $extendType = $this->annotationReader->getExtendTypeAnnotation($extendingClass);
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
