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
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_reduce;
use function assert;
use function sprintf;

/**
 * Analyzes classes and uses the @Type annotation to find the types automatically.
 */
class ClassFinderTypeMapper implements TypeMapperInterface, TypeExtenderInterface
{
    private GlobTypeMapperCache|null $globTypeMapperCache = null;
    private GlobExtendTypeMapperCache|null $globExtendTypeMapperCache = null;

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

    private function getMapClassToExtendTypeArray(): GlobExtendTypeMapperCache
    {
        $this->globExtendTypeMapperCache ??= $this->classFinderComputedCache->compute(
            $this->classFinder,
            // Not the key of 8.5, whose entries have no class for the hand-built types, so that their extensions were lost
            'classToExtendAnnotationsWithClass',
            function (ReflectionClass $refClass): GlobExtendAnnotationsCache|null {
                // Enum's are not types
                if ($refClass->isEnum()) {
                    return null;
                }

                $extendType = $this->annotationReader->getExtendTypeAnnotation($refClass);

                if ($extendType === null) {
                    return null;
                }

                $extendClassName = $extendType->getClass();
                if ($extendClassName !== null) {
                    try {
                        $targetType = $this->recursiveTypeMapper->mapClassToType($extendClassName);
                    } catch (CannotMapTypeException $e) {
                        $e->addExtendTypeInfo($refClass, $extendType);
                        throw $e;
                    }
                    $typeName = $targetType->name;
                } else {
                    $typeName = $extendType->getName();
                    assert($typeName !== null);
                    $targetType = $this->recursiveTypeMapper->mapNameToType($typeName);
                    if (! $targetType instanceof MutableObjectType) {
                        throw CannotMapTypeException::extendTypeWithBadTargetedClass($refClass->getName(), $extendType);
                    }
                    $extendClassName = $targetType->getMappedClassName();
                    $this->noticeExtensionByName($refClass->getName(), $typeName, $extendClassName);
                }

                // FIXME: $extendClassName === NULL!!!!!!
                return new GlobExtendAnnotationsCache($refClass->getName(), $extendClassName, $typeName);
            },
            static fn (array $entries) => array_reduce($entries, static function (GlobExtendTypeMapperCache $globExtendTypeMapperCache, GlobExtendAnnotationsCache|null $annotationsCache) {
                if ($annotationsCache === null) {
                    return $globExtendTypeMapperCache;
                }

                $globExtendTypeMapperCache->registerAnnotations($annotationsCache->sourceClass, $annotationsCache);

                return $globExtendTypeMapperCache;
            }, new GlobExtendTypeMapperCache()),
        );

        return $this->globExtendTypeMapperCache;
    }

    /** @param class-string<object>|null $extendClassName The class the extended type is mapped to */
    private function noticeExtensionByName(string $extendingClassName, string $typeName, string|null $extendClassName): void
    {
        if ($extendClassName === null) {
            return;
        }

        $defaultType = $this->getMaps()->getTypeByObjectClass($extendClassName);
        if ($defaultType === null || $defaultType === $this->getMaps()->getTypeByGraphQLTypeName($typeName)) {
            return;
        }

        Deprecation::once(sprintf(
            '%1$s extends type "%2$s" by name, and its fields are also added to the default type of %3$s. GraphQLite 9 only '
            . 'extends the named type. Declare the fields on the class that has the #[Type] of "%2$s" instead, and on an '
            . '#[ExtendType(class: ...)] class as well if the default type needs them.',
            $extendingClassName,
            $typeName,
            $extendClassName,
        ));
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
        foreach ($this->getMapClassToExtendTypeArray()->getExtendTypesByObjectClass($className) ?? [] as $extendingClass) {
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
        foreach ($this->getMapClassToExtendTypeArray()->getExtendTypesByGraphQLTypeName($typeName) ?? [] as $extendingClass) {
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
