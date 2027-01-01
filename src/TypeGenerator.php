<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\DuplicateDescriptionOnTypeException;
use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Type as TypeAttribute;
use TheCodingMachine\GraphQLite\Directives\DirectiveApplier;
use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\Directives\TypeSystemDirective;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use WeakMap;

use function array_column;
use function array_filter;
use function class_implements;
use function get_parent_class;
use function gettype;
use function interface_exists;
use function is_a;
use function is_object;

/**
 * This class is in charge of creating Webonyx GraphQL types from annotated objects that do not extend the
 * Webonyx ObjectType class.
 */
class TypeGenerator
{
    /**
     * Tracks every GraphQL type name for which an explicit description has already been contributed
     * via a #[Type] or #[ExtendType] attribute. Used to reject ambiguous multi-source descriptions
     * on the same type with a clear error.
     *
     * Keys are the resolved GraphQL type name, values are a human-readable source label (e.g. the
     * annotated class name) so the resulting exception points at both offending sources.
     *
     * @var array<string, string>
     */
    private array $explicitDescriptionSources = [];

    /**
     * The class each object type reads its own fields from: the PHP class it maps, or its type class
     *
     * @var WeakMap<MutableObjectType|MutableInterfaceType, class-string>
     */
    private WeakMap $fieldsClassNames;

    /** Built by {@see SchemaFactory}. */
    public function __construct(
        private NamingStrategyInterface $namingStrategy,
        private TypeRegistry $typeRegistry,
        private ContainerInterface $container,
        private RecursiveTypeMapperInterface $recursiveTypeMapper,
        private FieldsBuilder $fieldsBuilder,
        private DocBlockFactory $docBlockFactory,
        private DescriptionResolver $descriptionResolver,
        private DirectiveApplier $directiveApplier,
    )
    {
        /** @var WeakMap<MutableObjectType|MutableInterfaceType, class-string> $fieldsClassNames */
        $fieldsClassNames = new WeakMap();
        $this->fieldsClassNames = $fieldsClassNames;
    }

    /**
     * @param class-string $annotatedObjectClassName The FQCN of an object with a #[Type] attribute.
     *
     * @return MutableInterface&(MutableInterfaceType|MutableObjectType)
     *
     * @throws ReflectionException
     */
    public function mapAnnotatedObject(string $annotatedObjectClassName): MutableInterface
    {
        $refTypeClass = new ReflectionClass($annotatedObjectClassName);

        $typeField = AttributeReader::first($refTypeClass, TypeAttribute::class);

        if ($typeField === null) {
            throw MissingAttributeException::missingTypeException($annotatedObjectClassName);
        }

        $typeName = $this->namingStrategy->getOutputTypeName($refTypeClass->getName(), $typeField);

        if ($this->typeRegistry->hasType($typeName)) {
            return $this->typeRegistry->getMutableInterface($typeName);
        }

        $className = $typeField->getClass() ?? $refTypeClass->getName();
        if (! $typeField->isSelfType()) {
            if (! $refTypeClass->isInstantiable()) {
                throw new GraphQLRuntimeException('Class "' . $annotatedObjectClassName . '" annotated with #[Type(class: "' . $className . '")] must be instantiable.');
            }
            $annotatedObject = $this->container->get($annotatedObjectClassName);
            $isInterface = interface_exists($className);
        } else {
            $annotatedObject = null;
            $isInterface = $refTypeClass->isInterface();
        }

        $resolvedDescription = $this->descriptionResolver->resolve(
            $typeField->getDescription(),
            $this->extractClassDocblockSummary($refTypeClass),
        );

        if ($typeField->getDescription() !== null) {
            $this->explicitDescriptionSources[$typeName] = '#[Type] on ' . $refTypeClass->getName();
        }

        if ($isInterface) {
            $type = $this->createInterfaceType($typeName, $className, $annotatedObject);
        } else {
            $type = $this->createObjectType($typeName, $className, $annotatedObject, $typeField->isDefault());
        }

        if ($resolvedDescription !== null) {
            $type->description = $resolvedDescription;
        }

        // Instantiating the annotated object via the container (above) can reentrantly resolve and
        // register this very type, e.g. when a dependency in the container graph references it. If so,
        // reuse that instance rather than return the duplicate we just built, which would later trip
        // the registry identity check in RecursiveTypeMapper (the first-request crash in long-lived
        // workers). mapFactoryMethod() guards its own cache the same way after its container->get.
        // See https://github.com/thecodingmachine/graphqlite/issues/531
        //
        // The reentrant call already applied the directives below, so returning here keeps them
        // without applying them twice.
        if ($this->typeRegistry->hasType($type->name)) {
            return $this->typeRegistry->getMutableInterface($type->name);
        }

        if ($type instanceof MutableObjectType) {
            $type = $this->directiveApplier->applyToObjectType($type, $refTypeClass);
            $this->fieldsClassNames[$type] = $annotatedObject === null ? $className : $annotatedObject::class;

            return $type;
        }

        // No directive interface covers the INTERFACE location, so every directive here is misplaced.
        $directive = $refTypeClass->getAttributes(TypeSystemDirective::class, ReflectionAttribute::IS_INSTANCEOF)[0] ?? null;
        if ($directive !== null) {
            /** @var class-string $directiveClass */
            $directiveClass = $directive->getName();

            throw InvalidDirectiveException::notUsableAtLocation($directiveClass, 'INTERFACE', array_column(DirectiveLocation::of($directiveClass), 'value'));
        }

        return $type;
    }

    /**
     * @param class-string $className
     * @param object|null $annotatedObject The object that declares the fields, when the class itself does not
     */
    private function createObjectType(string $typeName, string $className, object|null $annotatedObject, bool $isDefault): MutableObjectType
    {
        return new MutableObjectType([
            'name' => $typeName,
            'fields' => function () use ($typeName, $className, $annotatedObject): array {
                $parentClassName = $this->findParentClassWithType($className);
                $parentType = $parentClassName !== null ? $this->recursiveTypeMapper->mapClassToType($parentClassName) : null;

                // A middleware may have changed the name a field is published under
                $fields = array_column($this->getAnnotatedFields($typeName, $className, $annotatedObject), null, 'name');
                if ($parentType !== null && $parentClassName !== null) {
                    $parentFields = $parentType->getFields() + $parentType->getHiddenFields();
                    $replacedFields = HiddenField::findCounterparts($fields, $parentFields);
                    $ownFields = array_filter($fields, function (FieldDefinition $field) use ($replacedFields, $parentClassName): bool {
                        $parentField = $replacedFields[$field->name] ?? null;
                        $originClassName = $parentField !== null ? $this->fieldsBuilder->findOtherOriginClass($field, $parentField) : null;

                        return $parentField === null || $originClassName === null || ! $this->isSettledAbove($parentClassName, $parentField, $originClassName);
                    });
                    $fields = [...HiddenField::withoutReplaced($parentFields, $ownFields), ...$ownFields];
                }

                // FIXME: we must get interfaces in THE CORRECT ORDER!!!!
                // FIXME: write tests for the order!!! => with 2 #[ExtendType] on the interface
                $interfaceNames = class_implements($className);
                foreach ($interfaceNames === false ? [] : $interfaceNames as $interface) {
                    if ($this->recursiveTypeMapper->findClosestMatchingParent($interface) === null) {
                        continue;
                    }

                    $interfaceType = $this->recursiveTypeMapper->mapClassToType($interface);
                    $fields += HiddenField::withoutReplaced($interfaceType->getFields() + $interfaceType->getHiddenFields(), $fields);
                }

                return $fields;
            },
            'interfaces' => fn (): array => $isDefault ? $this->recursiveTypeMapper->findInterfaces($className) : [],
        ], $className);
    }

    /**
     * The closest class above that has a type
     *
     * @param class-string $className
     *
     * @return class-string|null
     */
    private function findParentClassWithType(string $className): string|null
    {
        $parentClassName = get_parent_class($className);

        return $parentClassName === false ? null : $this->recursiveTypeMapper->findClosestMatchingParent($parentClassName);
    }

    /**
     * Whether the types above a type already chose the field they serve over a definition read from a class
     *
     * They did when that class is the class of the topmost type of the line to serve that field's definition or is
     * above it, or when the type class of one of the types above is that class or extends it. A definition nearer
     * than that stays with the type that read it.
     *
     * @param class-string $parentClassName The class of the parent type.
     * @param FieldDefinition $parentField The field the parent type serves.
     * @param class-string $originClassName The class the other definition of the field was read from.
     */
    private function isSettledAbove(string $parentClassName, FieldDefinition $parentField, string $originClassName): bool
    {
        // A type class can read the definition again below a type that replaced it, so the whole line is walked
        $definingClassName = $parentClassName;
        for ($className = $this->findParentClassWithType($parentClassName); $className !== null; $className = $this->findParentClassWithType($className)) {
            $typeAbove = $this->recursiveTypeMapper->mapClassToType($className);
            $fieldAbove = HiddenField::findCounterpart($parentField, $typeAbove->getFields() + $typeAbove->getHiddenFields());
            if ($fieldAbove === null || ! $this->fieldsBuilder->isSameDefinition($fieldAbove, $parentField)) {
                continue;
            }

            $definingClassName = $className;
        }

        if (is_a($definingClassName, $originClassName, true)) {
            return true;
        }

        for ($className = $parentClassName; $className !== null; $className = $this->findParentClassWithType($className)) {
            // A type built by hand has no fields class and inherits nothing: the types above it chose nothing for the line
            $fieldsClassName = $this->fieldsClassNames[$this->recursiveTypeMapper->mapClassToType($className)] ?? null;
            if ($fieldsClassName === null) {
                break;
            }

            if ($fieldsClassName !== $className && is_a($fieldsClassName, $originClassName, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param class-string $className
     * @param object|null $annotatedObject The object that declares the fields, when the interface itself does not
     */
    private function createInterfaceType(string $typeName, string $className, object|null $annotatedObject): MutableInterfaceType
    {
        // Psalm does not see that the closure takes it by reference
        $type = null;
        $type = new MutableInterfaceType([
            'name' => $typeName,
            // There is no need for an interface that extends another interface to get all its fields.
            // Indeed, if the interface is used, the extended interfaces will be used too. Therefore, fetching the fields
            // and putting them in the child interface is a waste of resources.
            'fields' => fn (): array => $this->getAnnotatedFields($typeName, $className, $annotatedObject),
            'resolveType' => function (mixed $value) use (&$type): MutableObjectType {
                if (! is_object($value)) {
                    throw new InvalidArgumentException('Expected object for resolveType. Got: "' . gettype($value) . '"');
                }

                return $this->recursiveTypeMapper->mapClassToObjectType($value::class, $type);
            },
        ], $className);

        return $type;
    }

    /**
     * @param class-string $className
     *
     * @return array<string, FieldDefinition>
     */
    private function getAnnotatedFields(string $typeName, string $className, object|null $annotatedObject): array
    {
        return $annotatedObject === null
            ? $this->fieldsBuilder->getSelfFields($className, $typeName)
            : $this->fieldsBuilder->getFields($annotatedObject, $typeName);
    }

    /**
     * @param object $annotatedObject An object with an #[ExtendType] attribute.
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws ReflectionException
     */
    public function extendAnnotatedObject(object $annotatedObject, MutableInterface $type): void
    {
        $refTypeClass = new ReflectionClass($annotatedObject);

        $extendType = AttributeReader::first($refTypeClass, ExtendType::class);

        if ($extendType === null) {
            throw MissingAttributeException::missingExtendTypeException();
        }

        $typeName = $type->name;

        $this->applyExtendTypeDescription($refTypeClass, $extendType, $type, $typeName);

        $type->addFields(function () use ($annotatedObject, $typeName) {
            return $this->fieldsBuilder->getFields($annotatedObject, $typeName);
        }, $refTypeClass->getName());
    }

    /**
     * Enforces the rule that a GraphQL type description may live on the base #[Type] OR on at most
     * one #[ExtendType], never both, and applies the #[ExtendType] description to the underlying
     * type when valid.
     *
     * @param ReflectionClass<object> $refTypeClass
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     */
    private function applyExtendTypeDescription(
        ReflectionClass $refTypeClass,
        ExtendType $extendType,
        MutableInterface $type,
        string $typeName,
    ): void {
        $explicitDescription = $extendType->getDescription();
        if ($explicitDescription === null) {
            return;
        }

        $sourceLabel = '#[ExtendType] on ' . $refTypeClass->getName();

        // The same extension comes back when extending the type failed the first time
        if (($this->explicitDescriptionSources[$typeName] ?? $sourceLabel) !== $sourceLabel) {
            $targetClass = $extendType->getClass() ?? $refTypeClass->getName();
            throw DuplicateDescriptionOnTypeException::forType(
                $targetClass,
                [$this->explicitDescriptionSources[$typeName], $sourceLabel],
            );
        }

        $this->explicitDescriptionSources[$typeName] = $sourceLabel;
        $type->description = $explicitDescription;
    }

    /**
     * Returns the docblock summary for a class, or null when docblock fallback is disabled or there is none.
     *
     * @param ReflectionClass<object> $refTypeClass
     */
    private function extractClassDocblockSummary(ReflectionClass $refTypeClass): string|null
    {
        if (! $this->descriptionResolver->isDocblockFallbackEnabled()) {
            return null;
        }

        $summary = $this->docBlockFactory->create($refTypeClass)->getSummary();

        return $summary === '' ? null : $summary;
    }
}
