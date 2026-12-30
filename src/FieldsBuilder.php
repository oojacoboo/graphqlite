<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Attribute;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\DocBlock\Tags\Var_;
use Psr\SimpleCache\InvalidArgumentException;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\InvalidParameterException;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\SourceFieldInterface;
use TheCodingMachine\GraphQLite\Annotations\Subscription;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewareInterface;
use TheCodingMachine\GraphQLite\Mappers\Parameters\TypeHandler;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\MagicPropertyResolver;
use TheCodingMachine\GraphQLite\Middlewares\MissingMagicGetException;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceConstructorParameterResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceMethodResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourcePropertyResolver;
use TheCodingMachine\GraphQLite\Parameters\InputTypeParameter;
use TheCodingMachine\GraphQLite\Parameters\InputTypeParameterInterface;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\Parameters\PrefetchDataParameter;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\TypeResolver;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;
use TheCodingMachine\GraphQLite\Utils\PropertyAccessor;
use Throwable;
use WeakMap;

use function array_column;
use function array_diff_key;
use function array_fill_keys;
use function array_intersect_key;
use function array_key_exists;
use function array_keys;
use function array_merge;
use function array_shift;
use function array_slice;
use function assert;
use function count;
use function get_debug_type;
use function get_parent_class;
use function in_array;
use function is_a;
use function is_string;
use function is_subclass_of;
use function key;
use function reset;
use function rtrim;
use function sprintf;
use function str_starts_with;
use function substr;
use function trim;

use const PHP_EOL;

/**
 * A class in charge if returning list of fields for queries / mutations / entities / input types
 */
class FieldsBuilder
{
    /**
     * The modifiers of a property that can't be set from outside its class: readonly, virtual, protected(set), private(set)
     *
     * The last three are numbers: their constants start with PHP 8.4, and PHP names the two set modifiers only since 8.5.
     */
    private const UNSETTABLE_MODIFIERS = ReflectionProperty::IS_READONLY | 512 | 2048 | 4096;

    private TypeHandler $typeMapper;

    /** @var array<class-string, true> The classes looked at for an access attribute, with their parents */
    private array $checkedForAccessAttributes = [];

    /**
     * Where each field was read: the class, the member or source field, and whether its "for" names the type it is on
     *
     * @var WeakMap<FieldDefinition|InputField, array{class: class-string, member: string, isForType: bool}>
     */
    private WeakMap $origins;

    /** Built by {@see SchemaFactory}. The arguments change in GraphQLite 9, where none of them is optional. */
    public function __construct(
        private readonly AnnotationReader $annotationReader,
        private readonly RecursiveTypeMapperInterface $recursiveTypeMapper,
        private readonly ArgumentResolver $argumentResolver,
        private readonly TypeResolver $typeResolver,
        private readonly DocBlockFactory $docBlockFactory,
        private readonly NamingStrategyInterface $namingStrategy,
        private readonly RootTypeMapperInterface $rootTypeMapper,
        private readonly ParameterMiddlewareInterface $parameterMapper,
        private readonly FieldMiddlewareInterface $fieldMiddleware,
        private readonly InputFieldMiddlewareInterface $inputFieldMiddleware,
        private readonly DescriptionResolver $descriptionResolver = new DescriptionResolver(true),
        private readonly FieldAccessorPrefixes $fieldAccessorPrefixes = new FieldAccessorPrefixes(),
    )
    {
        $this->typeMapper = new TypeHandler(
            $this->argumentResolver,
            $this->rootTypeMapper,
            $this->typeResolver,
            $this->docBlockFactory,
            $this->descriptionResolver,
        );
        /** @var WeakMap<FieldDefinition|InputField, array{class: class-string, member: string, isForType: bool}> $origins */
        $origins = new WeakMap();
        $this->origins = $origins;
    }

    /**
     * @return array<string, FieldDefinition>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getOperations(object $controller, Operation $operation): array
    {
        $annotationName = match ($operation) {
            Operation::Query => Query::class,
            Operation::Mutation => Mutation::class,
            Operation::Subscription => Subscription::class,
        };

        return $this->getFieldsByAnnotations($controller, $annotationName, false);
    }

    /**
     * @deprecated Use {@see getOperations()} with Operation::Query. Removed in GraphQLite 9.
     *
     * @return array<string, FieldDefinition>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getQueries(object $controller): array
    {
        return $this->getOperations($controller, Operation::Query);
    }

    /**
     * @deprecated Use {@see getOperations()} with Operation::Mutation. Removed in GraphQLite 9.
     *
     * @return array<string, FieldDefinition>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getMutations(object $controller): array
    {
        return $this->getOperations($controller, Operation::Mutation);
    }

    /**
     * @deprecated Use {@see getOperations()} with Operation::Subscription. Removed in GraphQLite 9.
     *
     * @return array<string, FieldDefinition>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getSubscriptions(object $controller): array
    {
        return $this->getOperations($controller, Operation::Subscription);
    }

    /**
     * Builds one query, mutation or subscription, or returns null if a field middleware hides it or a subclass may do so
     *
     * @internal
     *
     * @param class-string<AbstractGraphQLElement> $operation
     * @param string $name A name returned by {@see getOperationNames()}, which a field middleware may still change.
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getOperation(object $controller, string $operation, string $name): FieldDefinition|null
    {
        // A subclass may add or remove fields in getQueries() and its siblings.
        if (static::class !== self::class) {
            return null;
        }

        return $this->getFieldsByAnnotations($controller, $operation, false, declaredName: $name)[$name] ?? null;
    }

    /**
     * The names a controller declares its queries, mutations or subscriptions under, read without building them
     *
     * @internal
     *
     * @param ReflectionClass<object> $refClass
     * @param class-string<AbstractGraphQLElement> $operation
     *
     * @return list<string> A name declared twice is listed twice.
     */
    public function getOperationNames(ReflectionClass $refClass, string $operation): array
    {
        $names = [];

        foreach ($refClass->getMethods(ReflectionMethod::IS_PUBLIC) as $refMethod) {
            foreach ($this->annotationReader->getMethodAnnotations($refMethod, $operation) as $annotation) {
                $names[] = $this->getDeclaredName($annotation, $refMethod);
            }
        }

        return $names;
    }

    private function getDeclaredName(AbstractGraphQLElement $annotation, ReflectionMethod $refMethod): string
    {
        $name = $annotation->getName();

        return $name === null || $name === ''
            ? $this->namingStrategy->getFieldNameFromMethodName($refMethod->getName())
            : $name;
    }

    /**
     * @return array<string, FieldDefinition> QueryField indexed by name.
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getFields(object $controller, string|null $typeName = null): array
    {
        $fieldAnnotations = $this->getFieldsByAnnotations($controller, Annotations\Field::class, true, $typeName);

        $refClass = new ReflectionClass($controller);

        $fields = $this->withFieldsFromSourceAnnotations($fieldAnnotations, $refClass);

        if ($controller instanceof FromSourceFieldsInterface) {
            $refMethod = $refClass->getMethod('getSourceFields');
            $sourceFields = $controller->getSourceFields();
            self::noticeSubclasses($sourceFields, $refMethod);
            foreach ($this->getQueryFieldsFromSourceFields($sourceFields, $refClass) as $field) {
                $this->origins[$field] = ['class' => $refMethod->getDeclaringClass()->getName(), 'member' => 'getSourceFields()', 'isForType' => false];
                $fields[$field->name] = $field;
            }
        }

        return $fields;
    }

    /**
     * @param class-string $className
     * @param bool $isUpdate Removed in GraphQLite 9, so never pass it by name
     *
     * @return array<string,InputField>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getInputFields(string $className, string $inputName, bool $isUpdate = false): array
    {
        $refClass = new ReflectionClass($className);
        $this->noticeAccessAttributesOnClass($refClass);

        /** @var ReflectionMethod[]|ReflectionProperty[] $reflectorByFields */
        $reflectorByFields = [];

        $inputFields = [];
        $defaultProperties = $this->getClassDefaultProperties($refClass);

        $closestMatchingTypeClass = null;
        $parent = get_parent_class($refClass->getName());
        if ($parent !== false) {
            $closestMatchingTypeClass = $this->recursiveTypeMapper->findClosestMatchingParent($parent);
        }

        /** @var ReflectionProperty[]|ReflectionMethod[] $reflectors */
        $reflectors = [...$refClass->getProperties(), ...$refClass->getMethods(ReflectionMethod::IS_PUBLIC)];
        foreach ($reflectors as $reflector) {
            if ($closestMatchingTypeClass !== null && $closestMatchingTypeClass === $reflector->getDeclaringClass()->getName()) {
                // Optimisation: no need to fetch annotations from parent classes that are ALREADY GraphQL types.
                // We will merge the fields anyway.
                continue;
            }

            if ($reflector instanceof ReflectionMethod) {
                $fields = $this->getInputFieldsByMethodAnnotations(
                    $className,
                    $refClass,
                    $reflector,
                    Field::class,
                    false,
                    $defaultProperties,
                    $inputName,
                    $isUpdate,
                );
            } else {
                $fields = $this->getInputFieldsByPropertyAnnotations(
                    $className,
                    $refClass,
                    $reflector,
                    Field::class,
                    $defaultProperties,
                    $inputName,
                    $isUpdate,
                );
            }

            $duplicates = array_intersect_key($reflectorByFields, $fields);
            if ($duplicates) {
                $name = key($duplicates);
                assert(is_string($name));
                throw DuplicateMappingException::createForQuery(
                    $refClass->getName(),
                    $name,
                    $reflectorByFields[$name],
                    $reflector,
                );
            }

            $reflectorByFields = array_merge(
                $reflectorByFields,
                array_fill_keys(array_keys($fields), $reflector),
            );

            $inputFields = array_merge($inputFields, $fields);
        }

        // Make sure @Field annotations applied to parent's private properties are taken into
        // account as well.
        $parent = $refClass->getParentClass();
        if ($parent) {
            $parentFields = $this->getInputFields($parent->getName(), $inputName, $isUpdate);
            foreach (array_intersect_key($parentFields, $inputFields) as $name => $parentField) {
                $originClassName = $this->findOtherOriginClass($inputFields[$name], $parentField);
                if ($originClassName === null || ! is_a($parent->getName(), $originClassName, true) || ! $this->canHydrateWithParentField($name, $inputFields[$name], $parentField, $refClass)) {
                    continue;
                }

                $inputFields[$name] = $parentField;
            }
            $inputFields = array_merge($inputFields, array_diff_key($parentFields, $inputFields));
        }

        return $inputFields;
    }

    /**
     * Track Field annotation in a self targeted type
     *
     * @param class-string $className
     *
     * @return array<string, FieldDefinition> QueryField indexed by name.
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getSelfFields(string $className, string|null $typeName = null): array
    {
        $fieldAnnotations = $this->getFieldsByAnnotations(
            $className,
            Annotations\Field::class,
            false,
            $typeName,
        );

        return $this->withFieldsFromSourceAnnotations($fieldAnnotations, new ReflectionClass($className));
    }

    /**
     * The class a field was read from, when the field its parent serves under the same name is another definition
     *
     * Null when both are one definition, when the field was not read from a class, and when its "for" names the type.
     *
     * @internal
     *
     * @return class-string|null
     */
    public function findOtherOriginClass(FieldDefinition|InputField $field, FieldDefinition|InputField $parentField): string|null
    {
        $origin = $this->origins[$field] ?? null;
        if ($origin === null || $origin['isForType']) {
            return null;
        }

        return $this->isSameDefinition($field, $parentField) ? null : $origin['class'];
    }

    /**
     * Whether two fields are one object, or were read from the same member or source field
     *
     * @internal
     */
    public function isSameDefinition(FieldDefinition|InputField $field, FieldDefinition|InputField $otherField): bool
    {
        $origin = $this->origins[$field] ?? null;
        $otherOrigin = $this->origins[$otherField] ?? null;

        return $field === $otherField
            || ($origin !== null && $otherOrigin !== null && $origin['class'] === $otherOrigin['class'] && $origin['member'] === $otherOrigin['member']);
    }

    /**
     * Whether a class can be hydrated with the input field of its parent class in place of its own
     *
     * It can when the value reaches it the way it reaches the parent class: through a constructor parameter of the
     * same type, through the same setter, or through a property that can be written on the class. Its own field
     * stays when that field fills a constructor parameter the class requires.
     *
     * @param ReflectionClass<object> $refClass
     */
    private function canHydrateWithParentField(string $name, InputField $field, InputField $parentField, ReflectionClass $refClass): bool
    {
        $parentClass = $refClass->getParentClass();
        assert($parentClass !== false);

        $parameter = $this->findConstructorParameter($refClass, $name);
        if ($parentField->forConstructorHydration()) {
            $parentParameter = $this->findConstructorParameter($parentClass, $name);

            return $parameter !== null
                && $parentParameter !== null
                && (string) $parameter->getType() === (string) $parentParameter->getType();
        }

        if ($field->forConstructorHydration() && $parameter !== null && ! $parameter->isOptional()) {
            return false;
        }

        $parentOrigin = $this->origins[$parentField] ?? null;
        if ($parentOrigin === null || ! str_starts_with($parentOrigin['member'], '$')) {
            return true;
        }

        // What PropertyAccessor::setValue() does with an object of the class.
        $propertyName = substr($parentOrigin['member'], 1);
        $setter = PropertyAccessor::findSetter($refClass->getName(), $propertyName);
        if ($setter !== PropertyAccessor::findSetter($parentClass->getName(), $propertyName)) {
            return false;
        }

        if ($setter !== null) {
            return true;
        }

        if (! $refClass->hasProperty($propertyName) || ! $refClass->getProperty($propertyName)->isPublic()) {
            return $refClass->hasMethod('__call');
        }

        return ($refClass->getProperty($propertyName)->getModifiers() & self::UNSETTABLE_MODIFIERS) === 0;
    }

    /** To call with the field the middlewares returned, which may not be the one that was built. */
    private function setMemberOrigin(FieldDefinition|InputField $field, ReflectionMethod|ReflectionProperty $member, AbstractGraphQLElement $annotation, string|null $typeName): void
    {
        $this->origins[$field] = [
            'class' => $member->getDeclaringClass()->getName(),
            'member' => $member instanceof ReflectionMethod ? $member->getName() . '()' : '$' . $member->getName(),
            'isForType' => $annotation instanceof Field && in_array($typeName, $annotation->getFor() ?? [], true),
        ];
    }

    /**
     * @param ReflectionMethod $refMethod A method annotated with a Factory annotation.
     * @param int $skip Skip first N parameters if those are passed in externally
     *
     * @return array<string, ParameterInterface> Returns an array of parameters.
     *
     * @throws InvalidArgumentException
     */
    public function getParameters(ReflectionMethod $refMethod, int $skip = 0): array
    {
        $docBlockObj = $this->docBlockFactory->create($refMethod);

        $parameters = array_slice($refMethod->getParameters(), $skip);

        return $this->mapParameters($parameters, $docBlockObj);
    }

    /**
     * @param ReflectionMethod $refMethod A method annotated with a Decorate annotation.
     *
     * @return array<string, ParameterInterface> Returns an array of parameters.
     *
     * @throws InvalidArgumentException
     */
    public function getParametersForDecorator(ReflectionMethod $refMethod): array
    {
        // First parameter of a decorator is always $source so we're skipping that.
        return $this->getParameters($refMethod, 1);
    }

    /**
     * @param object|class-string $controller The controller instance, or the name of the source class name
     * @param class-string<AbstractGraphQLElement> $annotationName
     * @param bool $injectSource Whether to inject the source object or not as the first argument. True for @Field (unless @Type has no class attribute), false for @Query, @Mutation, and @Subscription.
     * @param string|null $typeName Type name for which fields should be extracted for.
     * @param string|null $declaredName Builds only the methods that declare a field under this name.
     *
     * @return array<string, FieldDefinition>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsByAnnotations(object|string $controller, string $annotationName, bool $injectSource, string|null $typeName = null, string|null $declaredName = null): array
    {
        $refClass = new ReflectionClass($controller);
        $this->noticeAccessAttributesOnClass($refClass);

        /** @var array<string, FieldDefinition> $queryList */
        $queryList = [];

        /** @var ReflectionMethod[]|ReflectionProperty[] $reflectorByFields */
        $reflectorByFields = [];

        $oldDeclaringClass = null;
        $context = null;

        $closestMatchingTypeClass = null;
        if ($annotationName === Field::class) {
            $parent = get_parent_class($refClass->getName());
            if ($parent !== false) {
                $closestMatchingTypeClass = $this->recursiveTypeMapper->findClosestMatchingParent($parent);
            }
        }

        /** @var ReflectionProperty[]|ReflectionMethod[] $reflectors */
        $reflectors = [...$refClass->getProperties(), ...$refClass->getMethods(ReflectionMethod::IS_PUBLIC)];
        foreach ($reflectors as $reflector) {
            if ($closestMatchingTypeClass !== null && $closestMatchingTypeClass === $reflector->getDeclaringClass()->getName()) {
                // Optimisation: no need to fetch annotations from parent classes that are ALREADY GraphQL types.
                // We will merge the fields anyway.
                continue;
            }

            if ($reflector instanceof ReflectionMethod) {
                $fields = $this->getFieldsByMethodAnnotations(
                    $controller,
                    $refClass,
                    $reflector,
                    $annotationName,
                    $injectSource,
                    $typeName,
                    $declaredName,
                );
            } else {
                $fields = $this->getFieldsByPropertyAnnotations(
                    $controller,
                    $refClass,
                    $reflector,
                    $annotationName,
                    $typeName,
                );
            }

            $duplicates = array_intersect_key($reflectorByFields, $fields);
            if ($duplicates) {
                $name = key($duplicates);
                assert(is_string($name));
                throw DuplicateMappingException::createForQuery(
                    $refClass->getName(),
                    $name,
                    $reflectorByFields[$name],
                    $reflector,
                );
            }

            $reflectorByFields = array_merge(
                $reflectorByFields,
                array_fill_keys(array_keys($fields), $reflector),
            );

            $queryList = array_merge($queryList, $fields);
        }

        return $queryList;
    }

    /** @param ReflectionClass<object> $refClass */
    private function noticeAccessAttributesOnClass(ReflectionClass $refClass): void
    {
        for ($class = $refClass; $class !== false; $class = $class->getParentClass()) {
            if (isset($this->checkedForAccessAttributes[$class->getName()])) {
                continue;
            }

            foreach (AnnotationReader::namesOf($class, Security::class, Logged::class, Right::class) as $attribute) {
                Deprecation::attribute($attribute, $class);
                if (self::isAllowedOnClasses($attribute)) {
                    continue;
                }

                Deprecation::once(sprintf(
                    '#[%s] on class %s has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each '
                    . 'method or property it is meant for.',
                    Deprecation::shortName($attribute),
                    $class->getName(),
                ));
            }

            // Last, so that a class is looked at again when the error handler throws
            $this->checkedForAccessAttributes[$class->getName()] = true;
        }
    }

    /**
     * Whether the attribute may be put on a class, so that its author reads it there; GraphQLite's own may not
     *
     * @param class-string $attribute
     */
    private static function isAllowedOnClasses(string $attribute): bool
    {
        try {
            $declaration = (new ReflectionClass($attribute))->getAttributes(Attribute::class)[0] ?? null;

            return $declaration !== null && ($declaration->newInstance()->flags & Attribute::TARGET_CLASS) !== 0;
        } catch (Throwable) {
            // PHP refuses to build this attribute, which 8.5 never did.
            return true;
        }
    }

    /**
     * Gets fields by class method annotations.
     *
     * @param class-string<AbstractGraphQLElement> $annotationName
     *
     * @return array<string, FieldDefinition>
     *
     * @throws InvalidArgumentException
     * @throws CannotMapTypeExceptionInterface
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsByMethodAnnotations(
        string|object $controller,
        ReflectionClass $refClass,
        ReflectionMethod $refMethod,
        string $annotationName,
        bool $injectSource,
        string|null $typeName = null,
        string|null $declaredName = null,
    ): array
    {
        $fields = [];

        $annotations = $this->annotationReader->getMethodAnnotations($refMethod, $annotationName);
        foreach ($annotations as $queryAnnotation) {
            $methodName = $refMethod->getName();

            if ($queryAnnotation instanceof Field) {
                $for = $queryAnnotation->getFor();
                if ($typeName && $for && ! in_array($typeName, $for)) {
                    continue;
                }
            }

            $name = $this->getDeclaredName($queryAnnotation, $refMethod);
            if ($declaredName !== null && $declaredName !== $name) {
                continue;
            }

            $docBlockObj = $this->docBlockFactory->create($refMethod);

            $description = $this->descriptionResolver->resolve(
                $queryAnnotation->getDescription(),
                $docBlockObj->getSummary() . "\n" . $docBlockObj->getDescription()->render(),
            );

            $outputType = $queryAnnotation->getOutputType();
            if ($outputType) {
                try {
                    $type = $this->typeResolver->mapNameToOutputType($outputType);
                } catch (CannotMapTypeExceptionInterface $e) {
                    $e->addReturnInfo($refMethod);
                    throw $e;
                }
            } else {
                $type = $this->typeMapper->mapReturnType($refMethod, $docBlockObj);
            }

            $parameters = $refMethod->getParameters();
            if ($injectSource === true) {
                $firstParameter = array_shift($parameters);
                // TODO: check that $first_parameter type is correct.
            }

            // TODO: remove once support for deprecated prefetchMethod on Field is removed.
            $prefetchDataParameter = $this->getPrefetchParameter($name, $refClass, $refMethod, $queryAnnotation);

            if ($prefetchDataParameter) {
                array_shift($parameters);
            }

            $args = $this->mapParameters($parameters, $docBlockObj);

            // TODO: remove once support for deprecated prefetchMethod on Field is removed.
            if ($prefetchDataParameter) {
                $args = ['__graphqlite_prefectData' => $prefetchDataParameter, ...$args];
            }

            $resolver = is_string($controller)
                ? new SourceMethodResolver($refMethod)
                /** @phpstan-ignore argument.type */
                : new ServiceResolver([$controller, $methodName]);

            $fieldDescriptor = new QueryFieldDescriptor(
                name: $name,
                type: $type,
                resolver: $resolver,
                originalResolver: $resolver,
                parameters: $args,
                injectSource: $injectSource,
                description: $description !== null ? trim($description) : null,
                deprecationReason: $this->getDeprecationReason($docBlockObj),
                middlewareAnnotations: $this->annotationReader->getMiddlewareAnnotations($refMethod),
            );

            $field = $this->buildField($fieldDescriptor);

            if ($field === null) {
                continue;
            }

            if (isset($fields[$name])) {
                throw DuplicateMappingException::createForQueryInOneMethod($name, $refMethod);
            }
            $this->setMemberOrigin($field, $refMethod, $queryAnnotation, $typeName);
            $fields[$name] = $field;
        }

        return $fields;
    }

    /**
     * Gets fields by class property annotations.
     *
     * @param class-string<AbstractGraphQLElement> $annotationName
     *
     * @return array<string, FieldDefinition>
     *
     * @throws InvalidArgumentException
     * @throws CannotMapTypeException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsByPropertyAnnotations(
        string|object $controller,
        ReflectionClass $refClass,
        ReflectionProperty $refProperty,
        string $annotationName,
        string|null $typeName = null,
    ): array
    {
        $fields = [];
        $annotations = $this->annotationReader->getPropertyAnnotations($refProperty, $annotationName);
        foreach ($annotations as $queryAnnotation) {
            if ($queryAnnotation instanceof Field) {
                $for = $queryAnnotation->getFor();
                if ($typeName && $for && ! in_array($typeName, $for)) {
                    continue;
                }
            }

            $docBlock = $this->docBlockFactory->create($refProperty);

            $name = $queryAnnotation->getName() ?: $refProperty->getName();

            $docblockDescription = $docBlock->getSummary() . PHP_EOL . $docBlock->getDescription()->render();

            /** @var Var_[] $varTags */
            $varTags = $docBlock->getTagsByName('var');
            $varTag = reset($varTags);
            if ($varTag) {
                $docblockDescription .= PHP_EOL . $varTag->getDescription();
            }

            $description = $this->descriptionResolver->resolve(
                $queryAnnotation->getDescription(),
                $docblockDescription,
            );

            $outputType = $queryAnnotation->getOutputType();
            if ($outputType) {
                $type = $this->typeResolver->mapNameToOutputType($outputType);
            } else {
                $type = $this->typeMapper->mapPropertyType($refProperty, $docBlock, false);
                assert($type instanceof OutputType);
            }

            $originalResolver = new SourcePropertyResolver($refProperty);
            $resolver = is_string($controller)
                ? $originalResolver
                : static fn () => PropertyAccessor::getValue($controller, $refProperty->getName());

            $fieldDescriptor = new QueryFieldDescriptor(
                name: $name,
                type: $type,
                resolver: $resolver,
                originalResolver: $originalResolver,
                injectSource: false,
                description: $description !== null ? trim($description) : null,
                deprecationReason: $this->getDeprecationReason($docBlock),
                middlewareAnnotations: $this->annotationReader->getMiddlewareAnnotations($refProperty),
            );

            $field = $this->buildField($fieldDescriptor);

            if ($field === null) {
                continue;
            }

            if (isset($fields[$name])) {
                throw DuplicateMappingException::createForQueryInOneProperty($name, $refProperty);
            }
            $this->setMemberOrigin($field, $refProperty, $queryAnnotation, $typeName);
            $fields[$name] = $field;
        }

        return $fields;
    }

    /**
     * Adds the fields of the #[SourceField] and #[MagicField] attributes of a class line, those of the nearest class first
     *
     * A source field takes the place of a #[Field] member of the same name, unless a class below the
     * one carrying the attribute declares that member.
     *
     * @param array<string, FieldDefinition> $memberFields
     * @param ReflectionClass<object> $refClass
     *
     * @return array<string, FieldDefinition>
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws ReflectionException
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function withFieldsFromSourceAnnotations(array $memberFields, ReflectionClass $refClass): array
    {
        // A middleware may have changed the name a member field is published under
        $publishedMemberFields = array_column($memberFields, null, 'name');
        $fields = [];

        for ($declaringClass = $refClass; $declaringClass !== false; $declaringClass = $declaringClass->getParentClass()) {
            $sourceFields = $this->annotationReader->getClassAnnotations($declaringClass, SourceFieldInterface::class, false);
            self::noticeSubclasses($sourceFields, $declaringClass);

            $classFields = [];
            foreach ($this->getQueryFieldsFromSourceFields($sourceFields, $refClass) as $field) {
                $memberOrigin = isset($publishedMemberFields[$field->name]) ? $this->origins[$publishedMemberFields[$field->name]] ?? null : null;
                if ($memberOrigin !== null && is_subclass_of($memberOrigin['class'], $declaringClass->getName())) {
                    continue;
                }

                $this->origins[$field] = ['class' => $declaringClass->getName(), 'member' => '@' . $field->name, 'isForType' => false];
                $classFields[$field->name] = $field;
            }

            $fields += $classFields;
        }

        return [...$memberFields, ...$fields];
    }

    /**
     * The source fields and the attributes they list that extend one of GraphQLite's
     *
     * @param SourceFieldInterface[] $sourceFields
     * @param ReflectionClass<object>|ReflectionMethod $element Where the source fields are written
     */
    private static function noticeSubclasses(array $sourceFields, ReflectionClass|ReflectionMethod $element): void
    {
        foreach ($sourceFields as $sourceField) {
            $attributes = [$sourceField, ...$sourceField->getMiddlewareAnnotations()->getAnnotationsByType(MiddlewareAnnotationInterface::class)];
            foreach ($sourceField->getParameterAnnotations() as $parameterAnnotations) {
                $attributes = [...$attributes, ...$parameterAnnotations->getAllAnnotations()];
            }

            foreach ($attributes as $attribute) {
                Deprecation::subclass($attribute::class, $element);
            }
        }
    }

    /**
     * @param SourceFieldInterface[] $sourceFields
     * @param ReflectionClass<object> $refClass
     *
     * @return FieldDefinition[]
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws ReflectionException
     * @throws FieldNotFoundException
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getQueryFieldsFromSourceFields(
        array $sourceFields,
        ReflectionClass $refClass,
    ): array
    {
        if (empty($sourceFields)) {
            return [];
        }

        $typeField = $this->annotationReader->getTypeAnnotation($refClass);
        $extendTypeField = $this->annotationReader->getExtendTypeAnnotation($refClass);

        if ($typeField !== null) {
            $objectClass = $typeField->getClass();
        } elseif ($extendTypeField !== null) {
            $objectClass = $extendTypeField->getClass();
            if ($objectClass === null) {
                // We need to be able to fetch the mapped PHP class from the object type!
                $typeName = $extendTypeField->getName();
                assert($typeName !== null);
                $targetedType = $this->recursiveTypeMapper->mapNameToType($typeName);
                if (! $targetedType instanceof MutableObjectType) {
                    throw CannotMapTypeException::extendTypeWithBadTargetedClass($refClass->getName(), $extendTypeField);
                }
                $objectClass = $targetedType->getMappedClassName();
                if ($objectClass === null) {
                    throw new CannotMapTypeException('@ExtendType(name="' . $extendTypeField->getName() . '") points to a GraphQL type that does not map a PHP class. Therefore, you cannot use the @SourceField annotation in conjunction with this @ExtendType.');
                }
            }
        } else {
            throw MissingAnnotationException::missingTypeExceptionToUseSourceField();
        }

        $objectRefClass = new ReflectionClass($objectClass);

        $queryList = [];
        foreach ($sourceFields as $sourceField) {
            if (! $sourceField instanceof SourceField && ! $sourceField instanceof MagicField) {
                Deprecation::once(sprintf(
                    '%s implements SourceFieldInterface, which GraphQLite 9 removes. Return a SourceField.',
                    get_debug_type($sourceField),
                ));
            }

            if (! $sourceField->shouldFetchFromMagicProperty()) {
                try {
                    $refMethod = $this->getMethodFromPropertyName(
                        $objectRefClass,
                        $sourceField->getSourceName() ?? $sourceField->getName(),
                    );
                } catch (FieldNotFoundException $e) {
                    throw FieldNotFoundException::wrapWithCallerInfo($e, $refClass->getName());
                }

                if (! $refMethod->isPublic()) {
                    Deprecation::once(sprintf(
                        '#[SourceField(name: "%s")] uses %s::%s(), which is not public. GraphQLite 9 skips it. Make the method public, or '
                        . 'name another one with sourceName.',
                        $sourceField->getName(),
                        $objectRefClass->getName(),
                        $refMethod->getName(),
                    ));
                }

                $docBlockObj = $this->docBlockFactory->create($refMethod);
                $docBlockDescription = rtrim($docBlockObj->getSummary() . "\n" . $docBlockObj->getDescription()->render());

                $deprecated = $docBlockObj->getTagsByName('deprecated');
                $deprecationReason = null;
                if (count($deprecated) >= 1) {
                    $deprecationReason = trim((string) $deprecated[0]);
                }

                $description = $this->descriptionResolver->resolve(
                    $sourceField->getDescription(),
                    $docBlockDescription,
                );
                $args = $this->mapParameters($refMethod->getParameters(), $docBlockObj, $sourceField);

                $outputType = $sourceField->getOutputType();
                $phpTypeStr = $sourceField->getPhpType();
                if ($outputType !== null) {
                    $type = $this->resolveOutputType($outputType, $refClass, $sourceField);
                } elseif ($phpTypeStr !== null) {
                    $type = $this->resolvePhpType($phpTypeStr, $refClass, $refMethod);
                } else {
                    $type = $this->typeMapper->mapReturnType($refMethod, $docBlockObj);
                }

                $resolver = new SourceMethodResolver($refMethod);

                $fieldDescriptor = new QueryFieldDescriptor(
                    name: $sourceField->getName(),
                    type: $type,
                    resolver: $resolver,
                    originalResolver: $resolver,
                    parameters: $args,
                    description: $description,
                    deprecationReason: $deprecationReason ?? null,
                );
            } else {
                $outputType = $sourceField->getOutputType();
                if ($outputType !== null) {
                    $type = $this->resolveOutputType($outputType, $refClass, $sourceField);
                } else {
                    $phpTypeStr = $sourceField->getPhpType();
                    assert($phpTypeStr !== null);
                    $magicGefRefMethod = $this->getMagicGetMethodFromSourceClassOrProxy($refClass);

                    $type = $this->resolvePhpType($phpTypeStr, $refClass, $magicGefRefMethod);
                }

                $resolver = new MagicPropertyResolver($refClass->getName(), $sourceField->getSourceName() ?? $sourceField->getName());

                $fieldDescriptor = new QueryFieldDescriptor(
                    name: $sourceField->getName(),
                    type: $type,
                    resolver: $resolver,
                    originalResolver: $resolver,
                    description: $sourceField->getDescription(),
                );
            }

            $fieldDescriptor = $fieldDescriptor
                ->withInjectSource(false)
                ->withMiddlewareAnnotations($sourceField->getMiddlewareAnnotations());

            $field = $this->buildField($fieldDescriptor);

            if ($field === null) {
                continue;
            }

            $queryList[] = $field;
        }

        return $queryList;
    }

    /**
     * @throws ReflectionException
     * @throws MissingAnnotationException
     * @throws MissingMagicGetException
     */
    private function getMagicGetMethodFromSourceClassOrProxy(
        ReflectionClass $proxyRefClass,
    ): ReflectionMethod
    {
        $magicGet = '__get';
        if ($proxyRefClass->hasMethod($magicGet)) {
            return $proxyRefClass->getMethod($magicGet);
        }

        $typeField = $this->annotationReader->getTypeAnnotation($proxyRefClass);
        if ($typeField === null) {
            throw MissingAnnotationException::missingTypeException($proxyRefClass->getName());
        }

        $sourceClassName = $typeField->getClass();
        $sourceRefClass = new ReflectionClass($sourceClassName);
        if (! $sourceRefClass->hasMethod($magicGet)) {
            throw MissingMagicGetException::cannotFindMagicGet($sourceClassName);
        }

        return $sourceRefClass->getMethod($magicGet);
    }

    /**
     * @param ReflectionClass<object> $refClass
     *
     * @throws CannotMapTypeExceptionInterface
     */
    private function resolveOutputType(
        string $outputType,
        ReflectionClass $refClass,
        SourceFieldInterface $sourceField,
    ): OutputType&Type
    {
        try {
            return $this->typeResolver->mapNameToOutputType($outputType);
        } catch (CannotMapTypeExceptionInterface $e) {
            $e->addSourceFieldInfo($refClass, $sourceField);
            throw $e;
        }
    }

    /**
     * @param ReflectionClass<object> $refClass
     *
     * @throws CannotMapTypeExceptionInterface
     */
    private function resolvePhpType(
        string $phpTypeStr,
        ReflectionClass $refClass,
        ReflectionMethod $refMethod,
    ): OutputType&Type
    {
        $typeResolver = new \phpDocumentor\Reflection\TypeResolver();

        $context = $this->docBlockFactory->createContext($refClass);
        $phpdocType = $typeResolver->resolve($phpTypeStr, $context);

        $fakeDocBlock = new DocBlock('', null, [new DocBlock\Tags\Return_($phpdocType)], $context);
        return $this->typeMapper->mapReturnType($refMethod, $fakeDocBlock);

        // TODO: add a catch to CannotMapTypeExceptionInterface and a "addMagicFieldInfo" method to know where the issues are coming from.
    }

    /**
     * @param ReflectionClass<T> $reflectionClass
     *
     * @throws ReflectionException
     * @throws FieldNotFoundException
     *
     * @template T of object
     */
    private function getMethodFromPropertyName(
        ReflectionClass $reflectionClass,
        string $propertyName,
    ): ReflectionMethod
    {
        if ($reflectionClass->hasMethod($propertyName)) {
            $methodName = $propertyName;
        } else {
            $methodName = PropertyAccessor::findGetter($reflectionClass->getName(), $propertyName, $this->fieldAccessorPrefixes);
            if (! $methodName) {
                throw FieldNotFoundException::missingField($reflectionClass->getName(), $propertyName);
            }
        }

        return $reflectionClass->getMethod($methodName);
    }

    /**
     * @param ReflectionParameter[] $refParameters
     *
     * @return array<string, ParameterInterface>
     *
     * @throws InvalidParameterException
     */
    private function mapParameters(
        array $refParameters,
        DocBlock $docBlock,
        SourceFieldInterface|null $sourceField = null,
    ): array
    {
        if (empty($refParameters)) {
            return [];
        }
        $args = [];

        $additionalParameterAnnotations = $sourceField?->getParameterAnnotations() ?? [];

        /** @var DocBlock\Tags\Param[] $paramTags */
        $paramTags = $docBlock->getTagsByName('param');

        $docBlockTypes = [];
        foreach ($paramTags as $paramTag) {
            $variableName = $paramTag->getVariableName();
            // Skip malformed @param tags with no variable name (phpdocumentor returns null for
            // those). PHPStan 8.5 rejects the implicit null-to-empty-string coercion.
            if ($variableName === null) {
                continue;
            }
            $docBlockTypes[$variableName] = $paramTag->getType();
        }

        $parameterAnnotationsPerParameter = $this->annotationReader->getParameterAnnotationsPerParameter($refParameters);

        foreach ($refParameters as $parameter) {
            $parameterAnnotations = $parameterAnnotationsPerParameter[$parameter->getName()]
                ?? new ParameterAnnotations([]);

            if (! empty($additionalParameterAnnotations[$parameter->getName()])) {
                $parameterAnnotations->merge($additionalParameterAnnotations[$parameter->getName()]);
                unset($additionalParameterAnnotations[$parameter->getName()]);
            }

            $parameterObj = $this->parameterMapper->mapParameter(
                $parameter,
                $docBlock,
                $docBlockTypes[$parameter->getName()] ?? null,
                $parameterAnnotations,
                $this->typeMapper,
            );

            $args[$parameter->getName()] = $parameterObj;
        }

        // Sanity check, are the parameters declared in $additionalParameterAnnotations available
        // in $refParameters?
        if (! empty($additionalParameterAnnotations)) {
            $refParameter = reset($refParameters);
            foreach ($additionalParameterAnnotations as $parameterName => $parameterAnnotations) {
                $annotation = $parameterAnnotations->firstGiven();
                if ($annotation === null) {
                    continue;
                }

                $refMethod = $refParameter->getDeclaringFunction();
                assert($refMethod instanceof ReflectionMethod);
                throw InvalidParameterException::parameterNotFoundFromSourceField(
                    $refParameter->getName(),
                    $annotation::class,
                    $refMethod,
                );
            }
        }

        return $args;
    }

    /**
     * Extracts deprecation reason from doc block.
     */
    private function getDeprecationReason(DocBlock $docBlockObj): string|null
    {
        $deprecated = $docBlockObj->getTagsByName('deprecated');
        if (count($deprecated) >= 1) {
            return trim((string) $deprecated[0]);
        }

        return null;
    }

    /**
     * Extracts prefetch method info from annotation.
     *
     * TODO: remove once support for deprecated prefetchMethod on Field is removed.
     *
     * @throws InvalidArgumentException
     */
    private function getPrefetchParameter(
        string $fieldName,
        ReflectionClass $refClass,
        ReflectionMethod|ReflectionProperty $reflector,
        object $annotation,
    ): PrefetchDataParameter|null
    {
        if ($annotation instanceof Field) {
            $prefetchMethodName = $annotation->getPrefetchMethod();
            if ($prefetchMethodName !== null) {
                try {
                    $prefetchRefMethod = $refClass->getMethod($prefetchMethodName);
                } catch (ReflectionException $e) {
                    throw InvalidPrefetchMethodRuntimeException::methodNotFound(
                        $reflector,
                        $refClass,
                        $prefetchMethodName,
                        $e,
                    );
                }

                $prefetchParameters = $prefetchRefMethod->getParameters();
                array_shift($prefetchParameters);

                $prefetchDocBlockObj = $this->docBlockFactory->create($prefetchRefMethod);
                $prefetchArgs = $this->mapParameters($prefetchParameters, $prefetchDocBlockObj);

                return new PrefetchDataParameter(
                    fieldName: $fieldName,
                    resolver: static function (array $sources, ...$args) use ($prefetchMethodName) {
                        $source = $sources[0];

                        return $source->{$prefetchMethodName}($sources, ...$args);
                    },
                    parameters: $prefetchArgs,
                );
            }
        }

        return null;
    }

    /**
     * Gets input fields by class method annotations.
     *
     * @param class-string<AbstractGraphQLElement> $annotationName
     * @param array<string, mixed> $defaultProperties
     *
     * @return array<string, InputField>
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getInputFieldsByMethodAnnotations(
        string|object $controller,
        ReflectionClass $refClass,
        ReflectionMethod $refMethod,
        string $annotationName,
        bool $injectSource,
        array $defaultProperties,
        string|null $typeName = null,
        bool $isUpdate = false,
    ): array
    {
        $fields = [];

        $annotations = $this->annotationReader->getMethodAnnotations($refMethod, $annotationName);
        foreach ($annotations as $fieldAnnotations) {
            if (! ($fieldAnnotations instanceof Field)) {
                continue;
            }

            $for = $fieldAnnotations->getFor();
            if ($typeName && $for && ! in_array($typeName, $for)) {
                continue;
            }

            $docBlockObj = $this->docBlockFactory->create($refMethod);
            $methodName = $refMethod->getName();
            if (! $this->fieldAccessorPrefixes->hasSetterPrefix($methodName)) {
                continue;
            }

            $name = $fieldAnnotations->getName() ?: $this->namingStrategy->getInputFieldNameFromMethodName($methodName);
            $description = $this->descriptionResolver->resolve(
                $fieldAnnotations->getDescription(),
                $docBlockObj->getSummary() . "\n" . $docBlockObj->getDescription()->render(),
            );

            $parameters = $refMethod->getParameters();
            if ($injectSource === true) {
                // TODO: check that $first_parameter type is correct.
                $firstParameter = array_shift($parameters);
            }

            /** @var array<string, InputTypeParameterInterface> $args */
            $args = $this->mapParameters($parameters, $docBlockObj);

            $inputType = $fieldAnnotations->getInputType();
            if ($inputType) {
                try {
                    $type = $this->typeResolver->mapNameToInputType($inputType);
                } catch (CannotMapTypeExceptionInterface $e) {
                    $e->addReturnInfo($refMethod);
                    throw $e;
                }
            } else {
                $type = $args[$name]->getType();
                // A setter is not called when its field is omitted, so its PHP default never becomes the GraphQL
                // default; a field whose setter has one can only be optional by being nullable.
                if ($type instanceof NonNull && ($isUpdate || $this->isOptionalBySetterDefault($parameters, $name))) {
                    $type = $type->getWrappedType();
                }
            }

            assert($type instanceof InputType);

            $parameter = $args[$name];
            $descriptionItems = $parameter instanceof InputTypeParameter && $parameter->acceptsUndefined() && ! $type instanceof NonNull
                ? $this->descriptionResolver->describeUndefined($parameter->refusesNull())
                : [];

            $resolver = new SourceMethodResolver($refMethod);

            $inputFieldDescriptor = new InputFieldDescriptor(
                name: $name,
                type: $type,
                resolver: $resolver,
                originalResolver: $resolver,
                parameters: $args,
                injectSource: $injectSource,
                description: $description !== null ? trim($description) : null,
                descriptionItems: $descriptionItems,
                middlewareAnnotations: $this->annotationReader->getMiddlewareAnnotations($refMethod),
                isUpdate: $isUpdate,
                hasDefaultValue: $isUpdate,
                defaultValue: $parameter->getDefaultValue(),
            );

            $field = $this->buildInputField($inputFieldDescriptor);

            if ($field === null) {
                continue;
            }

            $this->setMemberOrigin($field, $refMethod, $fieldAnnotations, $typeName);
            $fields[$name] = $field;
        }

        return $fields;
    }

    /**
     * Gets input fields by class property annotations.
     *
     * @param class-string<AbstractGraphQLElement> $annotationName
     * @param array<string, mixed> $defaultProperties
     *
     * @return array<string, InputField>
     *
     * @throws InvalidArgumentException
     * @throws CannotMapTypeException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getInputFieldsByPropertyAnnotations(
        string|object $controller,
        ReflectionClass $refClass,
        ReflectionProperty $refProperty,
        string $annotationName,
        array $defaultProperties,
        string|null $typeName = null,
        bool $isUpdate = false,
    ): array
    {
        $fields = [];

        $annotations = $this->annotationReader->getPropertyAnnotations($refProperty, $annotationName);
        $docBlock = $this->docBlockFactory->create($refProperty);
        foreach ($annotations as $annotation) {
            if (! ($annotation instanceof Field)) {
                continue;
            }

            $for = $annotation->getFor();
            if ($typeName && $for && ! in_array($typeName, $for)) {
                continue;
            }

            $name = $annotation->getName() ?: $refProperty->getName();
            $inputType = $annotation->getInputType();
            $constructerParameters = $this->getClassConstructParameterNames($refClass);
            $forConstructorHydration = in_array($name, $constructerParameters);
            $constructorParameter = $forConstructorHydration ? $this->findConstructorParameter($refClass, $name) : null;
            $hasDefaultValue = $this->hasDefaultValue($refProperty, $defaultProperties);
            $inputProperty = $this->typeMapper->mapInputProperty(
                $refProperty,
                $docBlock,
                $name,
                $inputType,
                $defaultProperties[$refProperty->getName()] ?? null,
                $isUpdate ? true : null,
                $hasDefaultValue,
                $this->hydrationAcceptsNull($refClass, $refProperty, $constructorParameter),
            );

            $description = $this->descriptionResolver->resolve(
                $annotation->getDescription(),
                $inputProperty->getDescription(),
            );

            $type = $inputProperty->getType();
            if (! $inputType && $isUpdate && $type instanceof NonNull) {
                $type = $type->getWrappedType();
            }
            assert($type instanceof InputType);

            $descriptionItems = $inputProperty->acceptsUndefined() && ! $type instanceof NonNull
                ? $this->descriptionResolver->describeUndefined($inputProperty->refusesNull())
                : [];

            $resolver = $forConstructorHydration
                ? new SourceConstructorParameterResolver(
                    $refProperty->getDeclaringClass()->getName(),
                    $refProperty->getName(),
                )
                : new SourceInputPropertyResolver($refProperty);

            // setters and properties
            $inputFieldDescriptor = new InputFieldDescriptor(
                name: $inputProperty->getName(),
                type: $type,
                resolver: $resolver,
                originalResolver: $resolver,
                parameters: [$inputProperty->getName() => $inputProperty],
                injectSource: false,
                forConstructorHydration: $forConstructorHydration,
                description: $description !== null ? trim($description) : null,
                descriptionItems: $descriptionItems,
                middlewareAnnotations: $this->annotationReader->getMiddlewareAnnotations($refProperty),
                isUpdate: $isUpdate,
                hasDefaultValue: $inputProperty->hasDefaultValue(),
                defaultValue: $inputProperty->getDefaultValue(),
                // Otherwise an omitted field leaves the property uninitialized, or the constructor without its argument
                undefinedWhenOmitted: $inputProperty->isDefaultValueUndefined()
                    && ! ($constructorParameter?->isDefaultValueAvailable() ?? $hasDefaultValue),
            );

            $field = $this->buildInputField($inputFieldDescriptor);

            if ($field === null) {
                continue;
            }

            $this->setMemberOrigin($field, $refProperty, $annotation, $typeName);
            $fields[$name] = $field;
        }

        return $fields;
    }

    /** The field the middlewares and directives make of the descriptor, or null when one of them leaves it out */
    private function buildField(QueryFieldDescriptor $descriptor): FieldDefinition|null
    {
        $handler = new class implements FieldHandlerInterface {
            /** @var list<FieldDefinition> */
            public array $built = [];

            public function handle(QueryFieldDescriptor $fieldDescriptor): FieldDefinition
            {
                return $this->built[] = QueryField::fromFieldDescriptor($fieldDescriptor);
            }
        };

        $field = $this->fieldMiddleware->process($descriptor, $handler);
        if ($field !== null && ! in_array($field, $handler->built, true)) {
            self::noticeReplacedField($descriptor->getName());
        }

        return $field;
    }

    /** The input field the middlewares and directives make of the descriptor, or null when one of them leaves it out */
    private function buildInputField(InputFieldDescriptor $descriptor): InputField|null
    {
        $handler = new class implements InputFieldHandlerInterface {
            /** @var list<InputField> */
            public array $built = [];

            public function handle(InputFieldDescriptor $inputFieldDescriptor): InputField
            {
                return $this->built[] = InputField::fromFieldDescriptor($inputFieldDescriptor);
            }
        };

        $field = $this->inputFieldMiddleware->process($descriptor, $handler);
        if ($field !== null && ! in_array($field, $handler->built, true)) {
            self::noticeReplacedField($descriptor->getName());
        }

        return $field;
    }

    private static function noticeReplacedField(string $fieldName): void
    {
        Deprecation::once(sprintf(
            'A middleware or directive replaced field "%s" with one it built itself, which GraphQLite 9 does not allow. '
            . 'Change the descriptor instead, with withType(), withResolver() and the other with*() methods.',
            $fieldName,
        ));
    }

    /**
     * Whether a setter's own default makes its non-null field optional; a type named with #[UseInputType] is published as written
     *
     * @param ReflectionParameter[] $parameters
     */
    private function isOptionalBySetterDefault(array $parameters, string $name): bool
    {
        foreach ($parameters as $parameter) {
            if ($parameter->getName() === $name) {
                return $parameter->isDefaultValueAvailable() && AnnotationReader::named($parameter, UseInputType::class) === null;
            }
        }

        return false;
    }

    /**
     * Whether the constructor parameter or setter that receives an input property's value accepts null
     *
     * Mirrors {@see PropertyAccessor::setValue()}. Null when neither receives it, so the property type decides.
     */
    private function hydrationAcceptsNull(
        ReflectionClass $refClass,
        ReflectionProperty $refProperty,
        ReflectionParameter|null $constructorParameter,
    ): bool|null
    {
        if ($constructorParameter !== null) {
            return $constructorParameter->allowsNull();
        }

        $setter = PropertyAccessor::findSetter($refClass->getName(), $refProperty->getName());
        if ($setter === null) {
            return null;
        }

        $parameters = $refClass->getMethod($setter)->getParameters();

        return ! isset($parameters[0]) || $parameters[0]->allowsNull();
    }

    private function findConstructorParameter(ReflectionClass $refClass, string $name): ReflectionParameter|null
    {
        foreach ($refClass->getConstructor()?->getParameters() ?? [] as $parameter) {
            if ($parameter->getName() === $name) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * Whether an input property has a PHP default
     *
     * An untyped property's `null` default can't be told apart from no default at all, so it counts as none.
     *
     * @param array<string, mixed> $defaultProperties
     */
    private function hasDefaultValue(ReflectionProperty $refProperty, array $defaultProperties): bool
    {
        $name = $refProperty->getName();

        return isset($defaultProperties[$name])
            || ($refProperty->hasType() && array_key_exists($name, $defaultProperties));
    }

    /** @return string[] */
    private function getClassConstructParameterNames(ReflectionClass $refClass): array
    {
        $constructor = $refClass->getConstructor();

        if (! $constructor) {
            return [];
        }

        $names = [];
        foreach ($constructor->getParameters() as $parameter) {
            $names[] = $parameter->getName();
        }

        return $names;
    }

    /** @return array<string, mixed> */
    private function getClassDefaultProperties(ReflectionClass $refClass): array
    {
        $properties = $refClass->getDefaultProperties();

        foreach ($refClass->getConstructor()?->getParameters() ?? [] as $parameter) {
            if (! $parameter->isPromoted() || ! $parameter->isDefaultValueAvailable()) {
                continue;
            }

            $properties[$parameter->getName()] = $parameter->getDefaultValue();
        }

        return $properties;
    }
}
