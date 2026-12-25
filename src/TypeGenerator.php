<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionException;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\DuplicateDescriptionOnTypeException;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Type as TypeAnnotation;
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

use function array_column;
use function class_implements;
use function get_parent_class;
use function gettype;
use function interface_exists;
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
    }

    /**
     * @param class-string<object> $annotatedObjectClassName The FQCN of an object with a Type annotation.
     *
     * @return MutableInterface&(MutableInterfaceType|MutableObjectType)
     *
     * @throws ReflectionException
     */
    public function mapAnnotatedObject(string $annotatedObjectClassName): MutableInterface
    {
        $refTypeClass = new ReflectionClass($annotatedObjectClassName);

        $typeField = AttributeReader::first($refTypeClass, TypeAnnotation::class);

        if ($typeField === null) {
            throw MissingAnnotationException::missingTypeException($annotatedObjectClassName);
        }

        $typeName = $this->namingStrategy->getOutputTypeName($refTypeClass->getName(), $typeField);

        if ($this->typeRegistry->hasType($typeName)) {
            return $this->typeRegistry->getMutableInterface($typeName);
        }

        $className = $typeField->getClass() ?? $refTypeClass->getName();
        if (! $typeField->isSelfType()) {
            if (! $refTypeClass->isInstantiable()) {
                throw new GraphQLRuntimeException('Class "' . $annotatedObjectClassName . '" annotated with @Type(class="' . $className . '") must be instantiable.');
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
        // register this very type — e.g. a dependency in the container graph references it. If so,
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
            return $this->directiveApplier->applyToObjectType($type, $refTypeClass);
        }

        // No directive interface covers the INTERFACE location, so every directive here is misplaced.
        $directive = $refTypeClass->getAttributes(TypeSystemDirective::class, ReflectionAttribute::IS_INSTANCEOF)[0] ?? null;
        if ($directive !== null) {
            $directiveClass = $directive->getName();

            throw InvalidDirectiveException::notUsableAtLocation($directiveClass, 'INTERFACE', array_column(DirectiveLocation::of($directiveClass), 'value'));
        }

        return $type;
    }

    /**
     * @param class-string<object> $className
     * @param object|null $annotatedObject The object that declares the fields, when the class itself does not
     */
    private function createObjectType(string $typeName, string $className, object|null $annotatedObject, bool $isDefault): MutableObjectType
    {
        return new MutableObjectType([
            'name' => $typeName,
            'fields' => function () use ($typeName, $className, $annotatedObject): array {
                $parentClass = get_parent_class($className);
                $parentType = $parentClass !== false && $this->recursiveTypeMapper->findClosestMatchingParent($parentClass) !== null
                    ? $this->recursiveTypeMapper->mapClassToType($parentClass)
                    : null;

                $fields = $this->getAnnotatedFields($typeName, $className, $annotatedObject);
                if ($parentType !== null) {
                    $fields = [...$parentType->getFields(), ...$fields];
                }

                // FIXME: we must get interfaces in THE CORRECT ORDER!!!!
                // FIXME: write tests for the order!!! => with 2 @ExtendType on the interface
                foreach (class_implements($className) as $interface) {
                    if ($this->recursiveTypeMapper->findClosestMatchingParent($interface) === null) {
                        continue;
                    }

                    $fields += $this->recursiveTypeMapper->mapClassToType($interface)->getFields();
                }

                return $fields;
            },
            'interfaces' => fn (): array => $isDefault ? $this->recursiveTypeMapper->findInterfaces($className) : [],
        ], $className);
    }

    /**
     * @param class-string<object> $className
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
     * @param class-string<object> $className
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
     * @param object $annotatedObject An object with a ExtendType annotation.
     * @param MutableInterface&(MutableObjectType|MutableInterfaceType) $type
     *
     * @throws ReflectionException
     */
    public function extendAnnotatedObject(object $annotatedObject, MutableInterface $type): void
    {
        $refTypeClass = new ReflectionClass($annotatedObject);

        $extendTypeAnnotation = AttributeReader::first($refTypeClass, ExtendType::class);

        if ($extendTypeAnnotation === null) {
            throw MissingAnnotationException::missingExtendTypeException();
        }

        $typeName = $type->name;

        $this->applyExtendTypeDescription($refTypeClass, $extendTypeAnnotation, $type, $typeName);

        $type->addFields(function () use ($annotatedObject, $typeName) {
            return $this->fieldsBuilder->getFields($annotatedObject, $typeName);
        });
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
        ExtendType $extendTypeAnnotation,
        MutableInterface $type,
        string $typeName,
    ): void {
        $explicitDescription = $extendTypeAnnotation->getDescription();
        if ($explicitDescription === null) {
            return;
        }

        $sourceLabel = '#[ExtendType] on ' . $refTypeClass->getName();

        // The same extension comes back when extending the type failed the first time
        if (($this->explicitDescriptionSources[$typeName] ?? $sourceLabel) !== $sourceLabel) {
            $targetClass = $extendTypeAnnotation->getClass() ?? $refTypeClass->getName();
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
