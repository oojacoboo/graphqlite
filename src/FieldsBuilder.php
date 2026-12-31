<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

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
use TheCodingMachine\GraphQLite\Attributes\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Attributes\AbstractSourceField;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\InvalidParameterException;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\MisplacedAccessAttributeException;
use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type as TypeAttribute;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;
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
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;
use TheCodingMachine\GraphQLite\Utils\PropertyAccessor;
use TheCodingMachine\GraphQLite\Utils\UncalledMethods;
use WeakMap;

use function array_column;
use function array_diff_key;
use function array_filter;
use function array_intersect_key;
use function array_key_exists;
use function array_shift;
use function array_slice;
use function assert;
use function count;
use function in_array;
use function is_a;
use function is_string;
use function is_subclass_of;
use function reset;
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
    private const int UNSETTABLE_MODIFIERS = ReflectionProperty::IS_READONLY | 512 | 2048 | 4096;

    private TypeHandler $typeMapper;

    /** @var array<class-string, true> The classes that have no misplaced access attribute, nor their parents */
    private array $withoutAccessAttributes = [];

    /**
     * Where each field was read: the class, the member or source field, and whether its "for" names the type it is on
     *
     * @var WeakMap<FieldDefinition|InputField, array{class: class-string, member: string, isForType: bool}>
     */
    private WeakMap $origins;

    /**
     * The input fields that a middleware leaves out, which still take the place of the ones they replace
     *
     * @var WeakMap<InputField, true>
     */
    private WeakMap $hiddenInputFields;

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
        UncalledMethods::refuseInFieldsBuilder($this);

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
        /** @var WeakMap<InputField, true> $hiddenInputFields */
        $hiddenInputFields = new WeakMap();
        $this->hiddenInputFields = $hiddenInputFields;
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
        return array_filter(
            $this->getFieldsByAttribute($controller, $operation->attributeClass(), false),
            static fn (FieldDefinition $field): bool => ! $field instanceof HiddenField,
        );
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

        $field = $this->getFieldsByAttribute($controller, $operation->attributeClass(), false, declaredName: $name)[$name] ?? null;

        return $field instanceof HiddenField ? null : $field;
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
            foreach (AttributeReader::all($refMethod, $operation->attributeClass()) as $attribute) {
                $names[] = $this->getDeclaredName($attribute, $refMethod);
            }
        }

        return $names;
    }

    private function getDeclaredName(AbstractGraphQLElement $attribute, ReflectionMethod|ReflectionProperty $member): string
    {
        $name = $attribute->getName();
        if ($name !== null && $name !== '') {
            return $name;
        }

        return $member instanceof ReflectionProperty
            ? $member->getName()
            : $this->namingStrategy->getFieldNameFromMethodName($member->getName());
    }

    /**
     * @return array<string, FieldDefinition> By name, with a HiddenField for each one that a middleware leaves out
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getFields(object $controller, string|null $typeName = null): array
    {
        return $this->withSourceFields($controller, $this->getFieldsByAttribute($controller, Field::class, true, $typeName));
    }

    /**
     * @param class-string $className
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
        return array_filter(
            $this->getInputFieldsWithHidden($className, $inputName),
            fn (InputField $field): bool => ! isset($this->hiddenInputFields[$field]),
        );
    }

    /**
     * The input fields of a class and its parents, with those that a middleware leaves out
     *
     * @param class-string $className
     *
     * @return array<string,InputField>
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getInputFieldsWithHidden(string $className, string $inputName): array
    {
        $refClass = new ReflectionClass($className);
        $defaultProperties = $this->getClassDefaultProperties($refClass);

        $inputFields = $this->collectFields(
            $refClass,
            $this->findParentWithTypeOrInput($refClass),
            fn (ReflectionMethod|ReflectionProperty $member): array => $this->getInputFieldsOfMember($refClass, $member, $defaultProperties, $inputName),
        );

        $parent = $refClass->getParentClass();
        if ($parent === false) {
            return $inputFields;
        }

        $parentFields = $this->getInputFieldsWithHidden($parent->getName(), $inputName);
        foreach (array_intersect_key($parentFields, $inputFields) as $name => $parentField) {
            $originClassName = $this->findOtherOriginClass($inputFields[$name], $parentField);
            if ($originClassName === null || ! is_a($parent->getName(), $originClassName, true)) {
                continue;
            }

            $isHidden = isset($this->hiddenInputFields[$inputFields[$name]]) || isset($this->hiddenInputFields[$parentField]);
            if (! $isHidden && ! $this->canHydrateWithParentField($name, $inputFields[$name], $parentField, $refClass)) {
                continue;
            }

            $inputFields[$name] = $parentField;
        }

        // The walk does not see the private properties of a parent class
        return $inputFields + $parentFields;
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

    private function setMemberOrigin(FieldDefinition|InputField $field, ReflectionMethod|ReflectionProperty $member, AbstractGraphQLElement $attribute, string|null $typeName): void
    {
        $origin = [
            'class' => $member->getDeclaringClass()->getName(),
            'member' => $member instanceof ReflectionMethod ? $member->getName() . '()' : '$' . $member->getName(),
            'isForType' => $attribute instanceof Field && in_array($typeName, $attribute->getFor() ?? [], true),
        ];
        $this->origins[$field] = $origin;
        if (! ($field instanceof QueryField) && ! ($field instanceof HiddenField)) {
            return;
        }

        $field->origin = $origin['class'] . '::' . $origin['member'];
    }

    /**
     * Track #[Field] attribute in a self targeted type
     *
     * @param class-string $className
     *
     * @return array<string, FieldDefinition> By name, with a HiddenField for each one that a middleware leaves out
     *
     * @throws ReflectionException
     * @throws CannotMapTypeExceptionInterface
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    public function getSelfFields(string $className, string|null $typeName = null): array
    {
        return $this->withSourceFields($className, $this->getFieldsByAttribute($className, Field::class, false, $typeName));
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
     * @param ReflectionMethod $refMethod A method with a #[Factory] attribute.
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

        return $this->mapParameters($refMethod, $parameters, $docBlockObj);
    }

    /**
     * @param ReflectionMethod $refMethod A method with a #[Decorate] attribute.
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
     * @param class-string<AbstractGraphQLElement> $attributeClass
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
    private function getFieldsByAttribute(object|string $controller, string $attributeClass, bool $passesSource, string|null $typeName = null, string|null $declaredName = null): array
    {
        $refClass = new ReflectionClass($controller);
        $parent = $attributeClass === Field::class ? $refClass->getParentClass() : false;

        return $this->collectFields(
            $refClass,
            $parent === false ? null : $this->recursiveTypeMapper->findClosestMatchingParent($parent->getName()),
            fn (ReflectionMethod|ReflectionProperty $member): array => $this->getFieldsOfMember($controller, $member, $attributeClass, $passesSource, $typeName, $declaredName),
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
     * @template T of QueryField|HiddenField|InputField
     */
    private function collectFields(ReflectionClass $refClass, string|null $mappedParent, Closure $getFieldsOfMember): array
    {
        $this->refuseAccessAttributesOnClass($refClass);

        $fields = [];
        $members = [];
        $hiddenFields = [];
        foreach ([...$refClass->getProperties(), ...$refClass->getMethods(ReflectionMethod::IS_PUBLIC)] as $member) {
            if ($member->getDeclaringClass()->getName() === $mappedParent) {
                continue;
            }

            foreach ($getFieldsOfMember($member) as $name => $field) {
                if ($this->isHidden($field)) {
                    $hiddenFields[] = [$name, $field, $member->getDeclaringClass()->getName(), $members];
                    continue;
                }

                if (isset($members[$name])) {
                    throw DuplicateMappingException::createForQuery($refClass->getName(), $name, $members[$name], $member);
                }

                $fields[$name] = $field;
                $members[$name] = $member;
            }
        }

        foreach ($hiddenFields as [$name, $field, $className, $earlierMembers]) {
            // A middleware may choose between the members of one class, but the one of a parent class is replaced
            $otherMembers = array_filter(
                $members,
                static fn (ReflectionMethod|ReflectionProperty $member): bool => ! is_subclass_of($className, $member->getDeclaringClass()->getName()),
            );
            if (isset($otherMembers[$name])) {
                continue;
            }

            unset($fields[$name]);
            if (isset($earlierMembers[$field->name])) {
                // A middleware gave this field the name of that member, which it replaces as well
                unset($otherMembers[$field->name]);
            }

            // A middleware may have given the name to another member. A hidden input field stays, to keep the parent's one out
            if ($field instanceof HiddenField && in_array($field->name, array_column(array_intersect_key($fields, $otherMembers), 'name'), true)) {
                continue;
            }

            $fields[$name] = $field;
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

        AttributeReader::refuseOldNames($refClass);
        foreach ([Security::class, Logged::class, Right::class] as $accessAttribute) {
            foreach ($refClass->getAttributes($accessAttribute, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                /** @var class-string $attributeName */
                $attributeName = $attribute->getName();
                throw MisplacedAccessAttributeException::onClass($attributeName, $refClass->getName());
            }
        }

        // Only now, or a class refused by one request would pass in the next one
        $this->withoutAccessAttributes[$refClass->getName()] = true;
    }

    /**
     * The attributes of one class that a member carries for the type being built, going by their "for" argument
     *
     * @param class-string<T> $attributeClass
     *
     * @return array<int, T>
     *
     * @template T of AbstractGraphQLElement
     */
    private function getAttributesForType(ReflectionMethod|ReflectionProperty $member, string $attributeClass, string|null $typeName): array
    {
        return array_filter(AttributeReader::all($member, $attributeClass), static function (AbstractGraphQLElement $attribute) use ($typeName): bool {
            $for = ($attribute instanceof Field ? $attribute->getFor() : null) ?? [];

            // An empty string and '0' count as "no type", as null does
            return in_array($typeName, [null, '', '0'], true) || $for === [] || in_array($typeName, $for);
        });
    }

    /**
     * @param object|class-string $controller The controller instance, or the name of the source class name
     * @param class-string<AbstractGraphQLElement> $attributeClass
     *
     * @return array<string, QueryField|HiddenField> By the declared name
     *
     * @throws InvalidArgumentException
     * @throws CannotMapTypeExceptionInterface
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsOfMember(
        object|string $controller,
        ReflectionMethod|ReflectionProperty $member,
        string $attributeClass,
        bool $passesSource,
        string|null $typeName,
        string|null $declaredName,
    ): array
    {
        $fields = [];
        foreach ($this->getAttributesForType($member, $attributeClass, $typeName) as $attribute) {
            $name = $this->getDeclaredName($attribute, $member);
            if ($declaredName !== null && $declaredName !== $name) {
                continue;
            }

            $outputType = $attribute->getOutputType();
            try {
                // An empty string and '0' count as "not given"
                $type = in_array($outputType, [null, '', '0'], true) ? null : $this->typeResolver->mapNameToOutputType($outputType);
            } catch (CannotMapTypeExceptionInterface $e) {
                if ($member instanceof ReflectionMethod) {
                    $e->addReturnInfo($member);
                }

                throw $e;
            }

            $descriptor = $this->describeField($member, $attribute, $name, $type, is_string($controller) ? null : $controller, $passesSource);
            $field = $this->buildField($descriptor, new AttributeBag([], $member));
            if ($field instanceof HiddenField && isset($fields[$name])) {
                continue;
            }

            if (isset($fields[$name]) && ! $fields[$name] instanceof HiddenField) {
                throw $member instanceof ReflectionMethod
                    ? DuplicateMappingException::createForQueryInOneMethod($name, $member)
                    : DuplicateMappingException::createForQueryInOneProperty($name, $member);
            }

            $this->setMemberOrigin($field, $member, $attribute, $typeName);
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
        AbstractGraphQLElement|AbstractSourceField $attribute,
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
                $docBlockDescription .= PHP_EOL . (string) $varTag->getDescription();
            }

            $type ??= $this->typeMapper->mapPropertyType($member, $docBlock);
            $parameters = [];
            $originalResolver = new SourcePropertyResolver($member);
            $resolver = $service === null
                ? $originalResolver
                : static fn (): mixed => PropertyAccessor::getValue($service, $member->getName());
        } else {
            $type ??= $this->typeMapper->mapReturnType($member, $docBlock);
            $refParameters = $member->getParameters();
            if ($passesSource) {
                // TODO: check that the type of the first parameter is correct.
                array_shift($refParameters);
            }

            $parameters = $this->mapParameters($member, $refParameters, $docBlock, $attribute instanceof AbstractSourceField ? $attribute : null);
            $resolver = $originalResolver = $service === null
                ? new SourceMethodResolver($member)
                /** @phpstan-ignore argument.type */
                : new ServiceResolver([$service, $member->getName()], $passesSource);
        }

        $description = $this->descriptionResolver->resolve($attribute->getDescription(), $docBlockDescription);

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
     * Adds the fields of the #[SourceField] and #[MagicField] attributes of a class line, those of the nearest class first
     *
     * A source field takes the place of a #[Field] member of the same name, unless a class below the
     * one carrying the attribute declares that member.
     *
     * @param object|class-string $controller An object may list further ones in getSourceFields()
     * @param array<string, FieldDefinition> $memberFields
     *
     * @return array<string, FieldDefinition>
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws ReflectionException
     * @throws FieldNotFoundException
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function withSourceFields(object|string $controller, array $memberFields): array
    {
        $refClass = new ReflectionClass($controller);
        // A middleware may have changed the name a member field is published under
        $publishedMemberFields = array_column($memberFields, null, 'name');

        $fields = [];
        for ($declaringClass = $refClass; $declaringClass !== false; $declaringClass = $declaringClass->getParentClass()) {
            // Read together, because the last one of a name wins
            $sourceFields = array_filter(
                AttributeReader::all($declaringClass, AbstractSourceField::class),
                static fn (AbstractSourceField $sourceField): bool => $sourceField instanceof SourceField || $sourceField instanceof MagicField,
            );
            $classFields = $this->getFieldsFromSourceFields($sourceFields, $refClass);
            foreach ($classFields as $name => $field) {
                $memberField = HiddenField::findCounterpart($field, $publishedMemberFields);
                $memberOrigin = $memberField !== null ? $this->origins[$memberField] ?? null : null;
                if ($memberOrigin !== null && is_subclass_of($memberOrigin['class'], $declaringClass->getName())) {
                    unset($classFields[$name]);
                    continue;
                }

                $this->origins[$field] = ['class' => $declaringClass->getName(), 'member' => '@' . $name, 'isForType' => false];
                $field->origin = $declaringClass->getName() . '::@' . $name;
            }

            $fields += HiddenField::withoutReplaced($classFields, $fields);
        }

        if ($controller instanceof FromSourceFieldsInterface) {
            $declaringClassName = $refClass->getMethod('getSourceFields')->getDeclaringClass()->getName();
            foreach ($this->getFieldsFromSourceFields($controller->getSourceFields(), $refClass) as $name => $field) {
                $this->origins[$field] = ['class' => $declaringClassName, 'member' => 'getSourceFields()', 'isForType' => false];
                $fields = [...HiddenField::withoutReplaced($fields, [$name => $field]), $name => $field];
            }
        }

        return [...HiddenField::withoutReplaced($memberFields, $fields), ...$fields];
    }

    /**
     * @param AbstractSourceField[] $sourceFields
     * @param ReflectionClass<object> $refClass The type class that has the source fields, or a class below it
     *
     * @return array<string, QueryField|HiddenField> By the published name; the last one of a name wins
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws ReflectionException
     * @throws FieldNotFoundException
     * @throws InvalidArgumentException
     *
     * @phpstan-ignore-next-line - simple-cache < 2.0 issue
     */
    private function getFieldsFromSourceFields(array $sourceFields, ReflectionClass $refClass): array
    {
        if (empty($sourceFields)) {
            return [];
        }

        $sourceRefClass = new ReflectionClass($this->getSourceClass($refClass));

        $fields = [];
        foreach ($sourceFields as $sourceField) {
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

            $field = $this->buildField($descriptor, $sourceField->getAttributes());
            $fields = [...HiddenField::withoutReplaced($fields, [$field->name => $field]), $field->name => $field];
        }

        return $fields;
    }

    /**
     * The class whose members the #[SourceField] attributes of a type class name
     *
     * @param ReflectionClass<object> $refClass
     *
     * @return class-string
     *
     * @throws CannotMapTypeExceptionInterface
     * @throws MissingAttributeException
     */
    private function getSourceClass(ReflectionClass $refClass): string
    {
        $type = AttributeReader::first($refClass, TypeAttribute::class);
        if ($type !== null) {
            return $type->getClass() ?? $refClass->getName();
        }

        $extendType = AttributeReader::first($refClass, ExtendType::class);
        if ($extendType === null) {
            throw MissingAttributeException::missingTypeExceptionToUseSourceField();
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
            ?? throw new CannotMapTypeException('#[ExtendType(name: "' . $typeName . '")] points to a GraphQL type that does not map a PHP class. Therefore, you cannot use the #[SourceField] attribute in conjunction with this #[ExtendType].');
    }

    /**
     * @throws ReflectionException
     * @throws MissingAttributeException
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

        $typeField = AttributeReader::first($proxyRefClass, TypeAttribute::class);
        if ($typeField === null) {
            throw MissingAttributeException::missingTypeException($proxyRefClass->getName());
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
        AbstractSourceField $sourceField,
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
     * @param ReflectionParameter[] $refParameters Those of the method, without the ones that a caller of it fills itself
     *
     * @return array<string, ParameterInterface>
     *
     * @throws InvalidParameterException
     */
    private function mapParameters(
        ReflectionMethod $refMethod,
        array $refParameters,
        DocBlock $docBlock,
        AbstractSourceField|null $sourceField = null,
    ): array
    {
        /** @var array<string|int, list<object>> $attributesOfSourceField PHP turns a numeric name into an integer */
        $attributesOfSourceField = $sourceField?->getParameterAttributes() ?? [];
        foreach (array_diff_key($attributesOfSourceField, array_column($refParameters, null, 'name')) as $name => $attributes) {
            if ($attributes !== []) {
                throw InvalidParameterException::parameterNotFoundFromSourceField((string) $name, $attributes[0]::class, $refMethod);
            }
        }

        if (empty($refParameters)) {
            return [];
        }

        $this->refuseParameterAttributesOnMethod($refMethod, $refParameters, $sourceField);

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

        $args = [];
        foreach ($refParameters as $parameter) {
            // A parameter middleware may answer without asking for an attribute, which is when the bag reads them
            AttributeReader::refuseOldNames($parameter);
            $name = $parameter->getName();
            $args[$name] = $this->parameterMapper->mapParameter(
                $parameter,
                $docBlock,
                $docBlockTypes[$name] ?? null,
                new AttributeBag($attributesOfSourceField[$name] ?? [], $parameter),
                $this->typeMapper,
            );
        }

        return $args;
    }

    /**
     * PHP refuses such an attribute only when it is built, or not at all when its class allows methods too. Nothing reads it there,
     * so the argument it hides or fills would be published, and the one it validates accepted.
     *
     * @param ReflectionParameter[] $refParameters
     * @param AbstractSourceField|null $sourceField Its list of attributes counts as on the method
     *
     * @throws InvalidParameterException
     */
    private function refuseParameterAttributesOnMethod(
        ReflectionMethod $refMethod,
        array $refParameters,
        AbstractSourceField|null $sourceField,
    ): void
    {
        foreach ($refMethod->getAttributes() as $attribute) {
            /** @var class-string $attributeName */
            $attributeName = $attribute->getName();
            if (AttributeReader::isOnlyForParameters($attributeName)) {
                throw InvalidParameterException::attributeOnMethod($attributeName, $refMethod);
            }

            if (AttributeReader::namesParameter($attribute, $refParameters)) {
                throw InvalidParameterException::attributeWithTargetOnMethod($attributeName, $refMethod);
            }
        }

        if ($sourceField === null) {
            return;
        }

        foreach ($sourceField->getAttributes()->given() as $attribute) {
            if (AttributeReader::namesParameter($attribute, $refParameters)) {
                throw InvalidParameterException::attributeWithTargetInSourceField($attribute::class, $sourceField->getName(), $refMethod);
            }
        }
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
        foreach ($this->getAttributesForType($member, Field::class, $inputName) as $attribute) {
            if ($member instanceof ReflectionProperty) {
                $descriptor = $this->describeInputProperty($refClass, $member, $attribute, $defaultProperties);
            } elseif ($this->fieldAccessorPrefixes->hasSetterPrefix($member->getName())) {
                $descriptor = $this->describeSetter($member, $attribute);
            } else {
                continue;
            }

            $field = $this->buildInputField($descriptor, new AttributeBag([], $member));
            $this->setMemberOrigin($field, $member, $attribute, $inputName);
            $fields[$descriptor->getName()] = $field;
        }

        return $fields;
    }

    private function describeSetter(ReflectionMethod $refMethod, Field $attribute): InputFieldDescriptor
    {
        $docBlock = $this->docBlockFactory->create($refMethod);
        $name = $attribute->getName();
        // An empty string and '0' count as "not given"
        if (in_array($name, [null, '', '0'], true)) {
            $name = $this->namingStrategy->getInputFieldNameFromMethodName($refMethod->getName());
        }

        $description = $this->descriptionResolver->resolve($attribute->getDescription(), self::getDocBlockDescription($docBlock));

        $refParameters = $refMethod->getParameters();
        /** @var array<string, InputTypeParameterInterface> $parameters */
        $parameters = $this->mapParameters($refMethod, $refParameters, $docBlock);

        $inputType = $attribute->getInputType();
        // An empty string and '0' count as "not given"
        if (! in_array($inputType, [null, '', '0'], true)) {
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
        Field $attribute,
        array $defaultProperties,
    ): InputFieldDescriptor
    {
        $name = $attribute->getName();
        // An empty string and '0' count as "not given"
        if (in_array($name, [null, '', '0'], true)) {
            $name = $refProperty->getName();
        }

        $constructorParameter = $this->findConstructorParameter($refClass, $name);
        $hasDefaultValue = $this->hasDefaultValue($refProperty, $defaultProperties);
        $inputProperty = $this->typeMapper->mapInputProperty(
            $refProperty,
            $this->docBlockFactory->create($refProperty),
            $name,
            $attribute->getInputType(),
            $defaultProperties[$refProperty->getName()] ?? null,
            $hasDefaultValue,
            $this->hydrationAcceptsNull($refClass, $refProperty, $constructorParameter),
        );

        $description = $this->descriptionResolver->resolve($attribute->getDescription(), $inputProperty->getDescription());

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

    /** The published field, or a hidden one when a middleware leaves it out */
    private function buildField(QueryFieldDescriptor $field, AttributeBag $attributes): QueryField|HiddenField
    {
        $declaredName = $field->getName();
        $field = $field->withAttributes($attributes);
        foreach ($this->fieldMiddlewares as $middleware) {
            $processedField = $middleware->processField($field);
            if ($processedField === null) {
                return new HiddenField($field, $declaredName);
            }

            $field = $processedField;
        }

        return new QueryField($field, $declaredName);
    }

    /** The input field, marked as hidden when a middleware leaves it out */
    private function buildInputField(InputFieldDescriptor $field, AttributeBag $attributes): InputField
    {
        $field = $field->withAttributes($attributes);
        foreach ($this->inputFieldMiddlewares as $middleware) {
            $processedField = $middleware->processInputField($field);
            if ($processedField === null) {
                $hiddenField = new InputField($field);
                $this->hiddenInputFields[$hiddenField] = true;

                return $hiddenField;
            }

            $field = $processedField;
        }

        return new InputField($field);
    }

    private function isHidden(QueryField|HiddenField|InputField $field): bool
    {
        return $field instanceof HiddenField || ($field instanceof InputField && isset($this->hiddenInputFields[$field]));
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
