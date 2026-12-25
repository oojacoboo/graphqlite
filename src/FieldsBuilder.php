<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Attribute;
use Closure;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\DocBlock\Tags\Return_;
use phpDocumentor\Reflection\DocBlock\Tags\Var_;
use Psr\SimpleCache\InvalidArgumentException;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Annotations\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\InvalidParameterException;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\MisplacedAccessAttributeException;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\SourceFieldInterface;
use TheCodingMachine\GraphQLite\Annotations\Type as TypeAnnotation;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewareInterface;
use TheCodingMachine\GraphQLite\Mappers\Parameters\TypeHandler;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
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
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\TypeResolver;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;
use TheCodingMachine\GraphQLite\Utils\PropertyAccessor;

use function array_diff_key;
use function array_filter;
use function array_key_exists;
use function array_key_first;
use function array_shift;
use function array_slice;
use function assert;
use function count;
use function get_debug_type;
use function in_array;
use function is_string;
use function reset;
use function sprintf;
use function trim;

use const PHP_EOL;

/**
 * A class in charge if returning list of fields for queries / mutations / entities / input types
 */
class FieldsBuilder
{
    private TypeHandler $typeMapper;

    /** @var array<class-string<object>, true> The classes that have no misplaced access attribute, nor their parents */
    private array $withoutAccessAttributes = [];

    /**
     * Built by {@see SchemaFactory}.
     *
     * @param list<FieldMiddlewareInterface> $fieldMiddlewares In this order; the first wraps the resolver innermost
     * @param list<InputFieldMiddlewareInterface> $inputFieldMiddlewares In this order; the first wraps the resolver innermost
     */
    public function __construct(
        private readonly RecursiveTypeMapperInterface $recursiveTypeMapper,
        private readonly ArgumentResolver $argumentResolver,
        private readonly TypeResolver $typeResolver,
        private readonly DocBlockFactory $docBlockFactory,
        private readonly NamingStrategyInterface $namingStrategy,
        private readonly RootTypeMapperInterface $rootTypeMapper,
        private readonly ParameterMiddlewareInterface $parameterMapper,
        private readonly array $fieldMiddlewares,
        private readonly array $inputFieldMiddlewares,
        private readonly DescriptionResolver $descriptionResolver,
        private readonly FieldAccessorPrefixes $fieldAccessorPrefixes,
    )
    {
        $this->typeMapper = new TypeHandler(
            $this->argumentResolver,
            $this->rootTypeMapper,
            $this->typeResolver,
            $this->docBlockFactory,
            $this->descriptionResolver,
        );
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
        return $this->getFieldsByAnnotations($controller, $operation->attributeClass(), false);
    }

    /**
     * Builds one query, mutation or subscription, or returns null if a field middleware or a subclass removes it
     *
     * @internal
     *
     * @param string $name A name returned by {@see getOperationNames()}, which a field middleware may still change.
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getOperation(object $controller, Operation $operation, string $name): FieldDefinition|null
    {
        // A subclass may add or remove fields in getOperations().
        if (static::class !== self::class) {
            return $this->getOperations($controller, $operation)[$name] ?? null;
        }

        return $this->getFieldsByAnnotations($controller, $operation->attributeClass(), false, declaredName: $name)[$name] ?? null;
    }

    /**
     * The names a controller declares its queries, mutations or subscriptions under, read without building them
     *
     * @internal
     *
     * @param ReflectionClass<object> $refClass
     *
     * @return list<string> A name declared twice is listed twice.
     */
    public function getOperationNames(ReflectionClass $refClass, Operation $operation): array
    {
        $names = [];

        foreach ($refClass->getMethods(ReflectionMethod::IS_PUBLIC) as $refMethod) {
            foreach (AttributeReader::all($refMethod, $operation->attributeClass()) as $annotation) {
                $names[] = $this->getDeclaredName($annotation, $refMethod);
            }
        }

        return $names;
    }

    private function getDeclaredName(AbstractGraphQLElement $annotation, ReflectionMethod|ReflectionProperty $member): string
    {
        $name = $annotation->getName();
        if ($name !== null && $name !== '') {
            return $name;
        }

        return $member instanceof ReflectionProperty
            ? $member->getName()
            : $this->namingStrategy->getFieldNameFromMethodName($member->getName());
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
        return [
            ...$this->getFieldsByAnnotations($controller, Field::class, true, $typeName),
            ...$this->getFieldsFromSourceFields($controller),
        ];
    }

    /**
     * @param class-string<object> $className
     *
     * @return array<string,InputField>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getInputFields(string $className, string $inputName): array
    {
        $refClass = new ReflectionClass($className);
        $defaultProperties = $this->getClassDefaultProperties($refClass);

        $inputFields = $this->collectFields(
            $refClass,
            $this->findParentWithTypeOrInput($refClass),
            fn (ReflectionMethod|ReflectionProperty $member): array => $this->getInputFieldsOfMember($refClass, $member, $defaultProperties, $inputName),
        );

        // The walk does not see the private properties of a parent class
        $parent = $refClass->getParentClass();

        return $parent === false ? $inputFields : $inputFields + $this->getInputFields($parent->getName(), $inputName);
    }

    /**
     * Track Field annotation in a self targeted type
     *
     * @param class-string<object> $className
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
        return [
            ...$this->getFieldsByAnnotations($className, Field::class, false, $typeName),
            ...$this->getFieldsFromSourceFields($className),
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
     * @param bool $passesSource Whether the first parameter of the methods takes the source: true for the fields of a class that describes or extends another one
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
    private function getFieldsByAnnotations(object|string $controller, string $annotationName, bool $passesSource, string|null $typeName = null, string|null $declaredName = null): array
    {
        $refClass = new ReflectionClass($controller);
        $parent = $annotationName === Field::class ? $refClass->getParentClass() : false;

        return $this->collectFields(
            $refClass,
            $parent === false ? null : $this->recursiveTypeMapper->findClosestMatchingParent($parent->getName()),
            fn (ReflectionMethod|ReflectionProperty $member): array => $this->getFieldsOfMember($controller, $member, $annotationName, $passesSource, $typeName, $declaredName),
        );
    }

    /**
     * The fields that the properties and then the public methods of a class declare
     *
     * @param ReflectionClass<object> $refClass
     * @param string|null $mappedParent The parent class whose own fields are left out, because they are merged later
     * @param Closure(ReflectionMethod|ReflectionProperty): array<string, T> $getFieldsOfMember
     *
     * @return array<string, T> By the declared name, which a middleware may have changed in the field
     *
     * @template T of QueryField|InputField
     */
    private function collectFields(ReflectionClass $refClass, string|null $mappedParent, Closure $getFieldsOfMember): array
    {
        $this->refuseAccessAttributesOnClass($refClass);

        $fields = [];
        $members = [];
        foreach ([...$refClass->getProperties(), ...$refClass->getMethods(ReflectionMethod::IS_PUBLIC)] as $member) {
            if ($member->getDeclaringClass()->getName() === $mappedParent) {
                continue;
            }

            foreach ($getFieldsOfMember($member) as $name => $field) {
                if (isset($members[$name])) {
                    throw DuplicateMappingException::createForQuery($refClass->getName(), $name, $members[$name], $member);
                }

                $fields[$name] = $field;
                $members[$name] = $member;
            }
        }

        return $fields;
    }

    /**
     * The closest parent that has an output type or is an #[Input] by default
     *
     * @param ReflectionClass<object> $refClass
     */
    private function findParentWithTypeOrInput(ReflectionClass $refClass): string|null
    {
        while (($refClass = $refClass->getParentClass()) !== false) {
            $className = $refClass->getName();
            if ($this->recursiveTypeMapper->findClosestMatchingParent($className) === $className) {
                return $className;
            }

            foreach (AttributeReader::all($refClass, Input::class) as $input) {
                if ($input->isDefault()) {
                    return $className;
                }
            }
        }

        return null;
    }

    /**
     * PHP allows the attributes on a class, where nothing reads them and the fields would look protected
     *
     * @param ReflectionClass<object> $refClass
     */
    private function refuseAccessAttributesOnClass(ReflectionClass $refClass): void
    {
        if (isset($this->withoutAccessAttributes[$refClass->getName()])) {
            return;
        }

        $parent = $refClass->getParentClass();
        if ($parent !== false) {
            $this->refuseAccessAttributesOnClass($parent);
        }

        foreach ([Security::class, Logged::class, Right::class] as $accessAttribute) {
            foreach ($refClass->getAttributes($accessAttribute, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                if (! self::isAllowedOnClasses($attribute->getName())) {
                    throw MisplacedAccessAttributeException::onClass($attribute->getName(), $refClass->getName());
                }
            }
        }

        // Only now, or a class refused by one request would pass in the next one
        $this->withoutAccessAttributes[$refClass->getName()] = true;
    }

    /**
     * Whether the attribute may be put on a class, so that its author reads it there; GraphQLite's own may not
     *
     * @param class-string<object> $attribute
     */
    private static function isAllowedOnClasses(string $attribute): bool
    {
        $declaration = (new ReflectionClass($attribute))->getAttributes(Attribute::class)[0] ?? null;

        return $declaration !== null && ($declaration->newInstance()->flags & Attribute::TARGET_CLASS) !== 0;
    }

    /**
     * The attributes of one class that a member carries for the type being built, going by their "for" argument
     *
     * @param class-string<T> $annotationName
     *
     * @return array<int, T>
     *
     * @template T of AbstractGraphQLElement
     */
    private function getAnnotationsForType(ReflectionMethod|ReflectionProperty $member, string $annotationName, string|null $typeName): array
    {
        return array_filter(AttributeReader::all($member, $annotationName), static function (AbstractGraphQLElement $annotation) use ($typeName): bool {
            $for = $annotation instanceof Field ? $annotation->getFor() : null;

            return ! $typeName || ! $for || in_array($typeName, $for);
        });
    }

    /**
     * @param object|class-string $controller The controller instance, or the name of the source class name
     * @param class-string<AbstractGraphQLElement> $annotationName
     *
     * @return array<string, QueryField> By the declared name
     *
     * @throws InvalidArgumentException
     * @throws CannotMapTypeExceptionInterface
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsOfMember(
        object|string $controller,
        ReflectionMethod|ReflectionProperty $member,
        string $annotationName,
        bool $passesSource,
        string|null $typeName,
        string|null $declaredName,
    ): array
    {
        $fields = [];
        foreach ($this->getAnnotationsForType($member, $annotationName, $typeName) as $annotation) {
            $name = $this->getDeclaredName($annotation, $member);
            if ($declaredName !== null && $declaredName !== $name) {
                continue;
            }

            $outputType = $annotation->getOutputType();
            try {
                $type = $outputType ? $this->typeResolver->mapNameToOutputType($outputType) : null;
            } catch (CannotMapTypeExceptionInterface $e) {
                if ($member instanceof ReflectionMethod) {
                    $e->addReturnInfo($member);
                }

                throw $e;
            }

            $descriptor = $this->describeField($member, $annotation, $name, $type, is_string($controller) ? null : $controller, $passesSource);
            $field = $this->buildField($descriptor, $this->getMiddlewareAnnotations($member));
            if ($field === null) {
                continue;
            }

            if (isset($fields[$name])) {
                throw $member instanceof ReflectionMethod
                    ? DuplicateMappingException::createForQueryInOneMethod($name, $member)
                    : DuplicateMappingException::createForQueryInOneProperty($name, $member);
            }

            $fields[$name] = $field;
        }

        return $fields;
    }

    /**
     * The field that an attribute on a method or property, or a #[SourceField] that leads to it, publishes
     *
     * @param (OutputType&Type)|null $type The type the attribute names; null for the type of the member
     * @param object|null $service The object that has the member; null when the source of the field has it
     */
    private function describeField(
        ReflectionMethod|ReflectionProperty $member,
        AbstractGraphQLElement|SourceFieldInterface $annotation,
        string $name,
        (OutputType&Type)|null $type,
        object|null $service = null,
        bool $passesSource = false,
    ): QueryFieldDescriptor
    {
        $docBlock = $this->docBlockFactory->create($member);
        $docBlockDescription = self::getDocBlockDescription($docBlock);

        if ($member instanceof ReflectionProperty) {
            /** @var Var_[] $varTags */
            $varTags = $docBlock->getTagsByName('var');
            $varTag = reset($varTags);
            if ($varTag) {
                $docBlockDescription .= PHP_EOL . $varTag->getDescription();
            }

            $type ??= $this->typeMapper->mapPropertyType($member, $docBlock);
            $parameters = [];
            $originalResolver = new SourcePropertyResolver($member);
            $resolver = $service === null
                ? $originalResolver
                : static fn () => PropertyAccessor::getValue($service, $member->getName());
        } else {
            $type ??= $this->typeMapper->mapReturnType($member, $docBlock);
            $refParameters = $member->getParameters();
            if ($passesSource) {
                // TODO: check that the type of the first parameter is correct.
                array_shift($refParameters);
            }

            $parameters = $this->mapParameters($refParameters, $docBlock, $annotation instanceof SourceFieldInterface ? $annotation : null);
            $resolver = $originalResolver = $service === null
                ? new SourceMethodResolver($member)
                /** @phpstan-ignore argument.type */
                : new ServiceResolver([$service, $member->getName()], $passesSource);
        }

        $description = $this->descriptionResolver->resolve($annotation->getDescription(), $docBlockDescription);

        return new QueryFieldDescriptor(
            name: $name,
            type: $type,
            resolver: $resolver,
            originalResolver: $originalResolver,
            parameters: $parameters,
            description: $description !== null ? trim($description) : null,
            deprecationReason: $this->getDeprecationReason($docBlock),
        );
    }

    /**
     * The fields of the #[SourceField] and #[MagicField] attributes of a type class
     *
     * @param object|class-string $controller An object may list further ones in getSourceFields()
     *
     * @return array<string, QueryField> By the published name; the last one of a name wins
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws ReflectionException
     * @throws FieldNotFoundException
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsFromSourceFields(object|string $controller): array
    {
        $refClass = new ReflectionClass($controller);
        $sourceFields = $this->getSourceFields($refClass);
        if ($controller instanceof FromSourceFieldsInterface) {
            $sourceFields = [...$sourceFields, ...$controller->getSourceFields()];
        }

        if (empty($sourceFields)) {
            return [];
        }

        $sourceRefClass = new ReflectionClass($this->getSourceClass($refClass));

        $fields = [];
        foreach ($sourceFields as $sourceField) {
            if (! $sourceField instanceof SourceField && ! $sourceField instanceof MagicField) {
                Deprecation::once(sprintf(
                    '%s implements SourceFieldInterface, which GraphQLite 9 removes. Return or extend SourceField.',
                    get_debug_type($sourceField),
                ));
            }

            $name = $sourceField->getName();
            $sourceName = $sourceField->getSourceName() ?? $name;
            $member = null;
            if (! $sourceField->shouldFetchFromMagicProperty()) {
                $member = $this->findSourceMember($sourceRefClass, $sourceName)
                    ?? throw FieldNotFoundException::wrapWithCallerInfo(
                        FieldNotFoundException::missingField($sourceRefClass->getName(), $sourceName, $this->fieldAccessorPrefixes),
                        $refClass->getName(),
                    );
            }

            $outputType = $sourceField->getOutputType();
            $phpType = $sourceField->getPhpType();
            $type = match (true) {
                $outputType !== null => $this->resolveOutputType($outputType, $refClass, $sourceField),
                $phpType !== null => $this->resolvePhpType($phpType, $refClass, $member ?? $this->getMagicGetMethodFromSourceClassOrProxy($refClass)),
                default => null,
            };

            if ($member !== null) {
                $descriptor = $this->describeField($member, $sourceField, $name, $type);
            } else {
                assert($type !== null);
                $resolver = new MagicPropertyResolver($refClass->getName(), $sourceName);
                $descriptor = new QueryFieldDescriptor(
                    name: $name,
                    type: $type,
                    resolver: $resolver,
                    originalResolver: $resolver,
                    description: $sourceField->getDescription(),
                );
            }

            $field = $this->buildField($descriptor, $sourceField->getMiddlewareAnnotations());
            if ($field === null) {
                continue;
            }

            $fields[$field->name] = $field;
        }

        return $fields;
    }

    /**
     * The #[SourceField] and #[MagicField] attributes of a type class, then those of its parents
     *
     * @param ReflectionClass<object> $refClass
     *
     * @return list<SourceFieldInterface>
     */
    private function getSourceFields(ReflectionClass $refClass): array
    {
        $sourceFields = AttributeReader::all($refClass, SourceFieldInterface::class);
        $parent = $refClass->getParentClass();

        return $parent === false ? $sourceFields : [...$sourceFields, ...$this->getSourceFields($parent)];
    }

    /**
     * The class whose members the #[SourceField] attributes of a type class name
     *
     * @param ReflectionClass<object> $refClass
     *
     * @return class-string<object>
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws MissingAnnotationException
     */
    private function getSourceClass(ReflectionClass $refClass): string
    {
        $type = AttributeReader::first($refClass, TypeAnnotation::class);
        if ($type !== null) {
            return $type->getClass() ?? $refClass->getName();
        }

        $extendType = AttributeReader::first($refClass, ExtendType::class);
        if ($extendType === null) {
            throw MissingAnnotationException::missingTypeExceptionToUseSourceField();
        }

        $sourceClass = $extendType->getClass();
        if ($sourceClass !== null) {
            return $sourceClass;
        }

        // We need to be able to fetch the mapped PHP class from the object type!
        $typeName = $extendType->getName();
        assert($typeName !== null);
        $extendedType = $this->recursiveTypeMapper->mapNameToType($typeName);
        if (! $extendedType instanceof MutableObjectType && ! $extendedType instanceof MutableInterfaceType) {
            throw CannotMapTypeException::extendTypeWithBadTargetedClass($refClass->getName(), $extendType);
        }

        return $extendedType->getMappedClassName()
            ?? throw new CannotMapTypeException('@ExtendType(name="' . $typeName . '") points to a GraphQL type that does not map a PHP class. Therefore, you cannot use the @SourceField annotation in conjunction with this @ExtendType.');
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

        $typeField = AttributeReader::first($proxyRefClass, TypeAnnotation::class);
        if ($typeField === null) {
            throw MissingAnnotationException::missingTypeException($proxyRefClass->getName());
        }

        $sourceClassName = $typeField->getClass() ?? $proxyRefClass->getName();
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
        ReflectionMethod|ReflectionProperty $member,
    ): OutputType&Type
    {
        $context = $this->docBlockFactory->createContext($refClass);
        $phpdocType = (new \phpDocumentor\Reflection\TypeResolver())->resolve($phpTypeStr, $context);

        return $member instanceof ReflectionMethod
            ? $this->typeMapper->mapReturnType($member, new DocBlock('', null, [new Return_($phpdocType)], $context))
            : $this->typeMapper->mapPropertyType($member, new DocBlock('', null, [new Var_('', $phpdocType)], $context));

        // TODO: add a catch to CannotMapTypeExceptionInterface and a "addMagicFieldInfo" method to know where the issues are coming from.
    }

    /**
     * The public method of the name, or the public getter for it, or the public property
     *
     * @param ReflectionClass<object> $refClass
     */
    private function findSourceMember(ReflectionClass $refClass, string $name): ReflectionMethod|ReflectionProperty|null
    {
        if ($refClass->hasMethod($name) && $refClass->getMethod($name)->isPublic()) {
            return $refClass->getMethod($name);
        }

        $getter = PropertyAccessor::findGetter($refClass->getName(), $name, $this->fieldAccessorPrefixes);
        if ($getter !== null) {
            return $refClass->getMethod($getter);
        }

        $property = $refClass->hasProperty($name) ? $refClass->getProperty($name) : null;

        // A static property cannot be read from the source object
        return $property?->isPublic() && ! $property->isStatic() ? $property : null;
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

        $parameterAnnotationsPerParameter = $this->getParameterAnnotationsPerParameter($refParameters);

        foreach ($refParameters as $parameter) {
            $parameterAnnotations = $parameterAnnotationsPerParameter[$parameter->getName()];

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

    private function getMiddlewareAnnotations(ReflectionMethod|ReflectionProperty $member): MiddlewareAnnotations
    {
        return new MiddlewareAnnotations(AttributeReader::all($member, MiddlewareAnnotationInterface::class), $member);
    }

    /**
     * The attributes of each parameter, first those that the method carries for it
     *
     * @param non-empty-array<ReflectionParameter> $refParameters
     *
     * @return array<string, ParameterAnnotations>
     *
     * @throws InvalidParameterException
     */
    private function getParameterAnnotationsPerParameter(array $refParameters): array
    {
        $method = reset($refParameters)->getDeclaringFunction();
        assert($method instanceof ReflectionMethod);

        /** @var array<string, non-empty-list<ParameterAnnotationInterface>> $onMethod */
        $onMethod = [];
        foreach (AttributeReader::all($method, ParameterAnnotationInterface::class) as $annotation) {
            Deprecation::once(
                "Using '" . ParameterAnnotationInterface::class . "' over methods is deprecated. " .
                "Found attribute '" . $annotation::class .
                "' over '" . $method->getDeclaringClass()->getName() . ':' . $method->getName() . "'. " .
                "Please target annotation to the parameter '$" . $annotation->getTarget() . "' instead. " .
                'GraphQLite 9 no longer reads it there, so a validation or default it adds would stop working.',
            );

            $onMethod[$annotation->getTarget()][] = $annotation;
        }

        $annotationsPerParameter = [];
        foreach ($refParameters as $refParameter) {
            $name = $refParameter->getName();
            $annotationsPerParameter[$name] = new ParameterAnnotations(
                [...$onMethod[$name] ?? [], ...AttributeReader::all($refParameter, ParameterAnnotationInterface::class)],
                $refParameter,
            );
        }

        $unknownName = array_key_first(array_diff_key($onMethod, $annotationsPerParameter));
        if ($unknownName !== null) {
            throw InvalidParameterException::parameterNotFound($unknownName, $onMethod[$unknownName][0]::class, $method);
        }

        return $annotationsPerParameter;
    }

    private static function getDocBlockDescription(DocBlock $docBlock): string
    {
        return $docBlock->getSummary() . "\n" . $docBlock->getDescription()->render();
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
     * @param ReflectionClass<object> $refClass
     * @param array<string, mixed> $defaultProperties
     *
     * @return array<string, InputField> By the declared name; the last one of a name wins
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getInputFieldsOfMember(
        ReflectionClass $refClass,
        ReflectionMethod|ReflectionProperty $member,
        array $defaultProperties,
        string $inputName,
    ): array
    {
        $fields = [];
        foreach ($this->getAnnotationsForType($member, Field::class, $inputName) as $annotation) {
            if ($member instanceof ReflectionProperty) {
                $descriptor = $this->describeInputProperty($refClass, $member, $annotation, $defaultProperties);
            } elseif ($this->fieldAccessorPrefixes->hasSetterPrefix($member->getName())) {
                $descriptor = $this->describeSetter($member, $annotation);
            } else {
                continue;
            }

            $field = $this->buildInputField($descriptor, $this->getMiddlewareAnnotations($member));
            if ($field === null) {
                continue;
            }

            $fields[$descriptor->getName()] = $field;
        }

        return $fields;
    }

    private function describeSetter(ReflectionMethod $refMethod, Field $annotation): InputFieldDescriptor
    {
        $docBlock = $this->docBlockFactory->create($refMethod);
        $name = $annotation->getName() ?: $this->namingStrategy->getInputFieldNameFromMethodName($refMethod->getName());
        $description = $this->descriptionResolver->resolve($annotation->getDescription(), self::getDocBlockDescription($docBlock));

        $refParameters = $refMethod->getParameters();
        /** @var array<string, InputTypeParameterInterface> $parameters */
        $parameters = $this->mapParameters($refParameters, $docBlock);

        $inputType = $annotation->getInputType();
        if ($inputType) {
            try {
                $type = $this->typeResolver->mapNameToInputType($inputType);
            } catch (CannotMapTypeExceptionInterface $e) {
                $e->addReturnInfo($refMethod);
                throw $e;
            }
        } else {
            $type = $parameters[$name]->getType();
            // A setter is not called when its field is omitted, so its PHP default never becomes the GraphQL
            // default; a field whose setter has one can only be optional by being nullable.
            if ($type instanceof NonNull && $this->isOptionalBySetterDefault($refParameters, $name)) {
                $type = $type->getWrappedType();
            }
        }

        assert($type instanceof InputType);

        $parameter = $parameters[$name];
        $descriptionItems = $parameter instanceof InputTypeParameter && $parameter->acceptsUndefined() && ! $type instanceof NonNull
            ? $this->descriptionResolver->describeUndefined($parameter->refusesNull())
            : [];

        $resolver = new SourceMethodResolver($refMethod);

        return new InputFieldDescriptor(
            name: $name,
            type: $type,
            resolver: $resolver,
            originalResolver: $resolver,
            parameters: $parameters,
            description: $description !== null ? trim($description) : null,
            descriptionItems: $descriptionItems,
        );
    }

    /**
     * @param ReflectionClass<object> $refClass
     * @param array<string, mixed> $defaultProperties
     */
    private function describeInputProperty(
        ReflectionClass $refClass,
        ReflectionProperty $refProperty,
        Field $annotation,
        array $defaultProperties,
    ): InputFieldDescriptor
    {
        $name = $annotation->getName() ?: $refProperty->getName();
        $constructorParameter = $this->findConstructorParameter($refClass, $name);
        $hasDefaultValue = $this->hasDefaultValue($refProperty, $defaultProperties);
        $inputProperty = $this->typeMapper->mapInputProperty(
            $refProperty,
            $this->docBlockFactory->create($refProperty),
            $name,
            $annotation->getInputType(),
            $defaultProperties[$refProperty->getName()] ?? null,
            $hasDefaultValue,
            $this->hydrationAcceptsNull($refClass, $refProperty, $constructorParameter),
        );

        $description = $this->descriptionResolver->resolve($annotation->getDescription(), $inputProperty->getDescription());

        $type = $inputProperty->getType();
        $descriptionItems = $inputProperty->acceptsUndefined() && ! $type instanceof NonNull
            ? $this->descriptionResolver->describeUndefined($inputProperty->refusesNull())
            : [];

        $resolver = $constructorParameter !== null
            ? new SourceConstructorParameterResolver($refProperty->getDeclaringClass()->getName(), $refProperty->getName())
            : new SourceInputPropertyResolver($refProperty);

        return new InputFieldDescriptor(
            name: $name,
            type: $type,
            resolver: $resolver,
            originalResolver: $resolver,
            parameters: [$name => $inputProperty],
            description: $description !== null ? trim($description) : null,
            descriptionItems: $descriptionItems,
            hasDefaultValue: $inputProperty->hasDefaultValue(),
            defaultValue: $inputProperty->getDefaultValue(),
            // Otherwise an omitted field leaves the property uninitialized, or the constructor without its argument
            undefinedWhenOmitted: $inputProperty->isDefaultValueUndefined()
                && ! ($constructorParameter?->isDefaultValueAvailable() ?? $hasDefaultValue),
        );
    }

    /** The published field, or null when a middleware leaves it out */
    private function buildField(QueryFieldDescriptor $field, MiddlewareAnnotations $annotations): QueryField|null
    {
        $field = $field->withMiddlewareAnnotations($annotations);
        foreach ($this->fieldMiddlewares as $middleware) {
            $field = $middleware->processField($field);
            if ($field === null) {
                return null;
            }
        }

        return new QueryField($field);
    }

    /** The published input field, or null when a middleware leaves it out */
    private function buildInputField(InputFieldDescriptor $field, MiddlewareAnnotations $annotations): InputField|null
    {
        $field = $field->withMiddlewareAnnotations($annotations);
        foreach ($this->inputFieldMiddlewares as $middleware) {
            $field = $middleware->processInputField($field);
            if ($field === null) {
                return null;
            }
        }

        return new InputField($field);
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
                return $parameter->isDefaultValueAvailable() && AttributeReader::first($parameter, UseInputType::class) === null;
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
