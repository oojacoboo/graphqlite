<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Root;

use GraphQL\Language\AST\DirectiveNode;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type as GraphQLType;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Object_;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type as TypeAttribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralEnumTypeDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralEnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveAstBuilder;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\EnumTypeDirective;
use TheCodingMachine\GraphQLite\Directives\EnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Types\EnumType;
use TheCodingMachine\GraphQLite\Types\ExposedEnumCase;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use UnitEnum;

use function array_filter;
use function assert;
use function count;
use function enum_exists;
use function in_array;
use function ltrim;

/** Maps an enum class to a GraphQL type */
class EnumTypeMapper implements RootTypeMapperInterface
{
    /** @var array<class-string<UnitEnum>, EnumType> */
    private array $cacheByClass = [];
    /** @var array<string, EnumType> */
    private array $cacheByName = [];
    /** @var array<string, non-empty-list<enum-string>>|null */
    private array|null $nameToClassMapping = null;

    /** Built by {@see \TheCodingMachine\GraphQLite\SchemaFactory}. */
    public function __construct(
        private readonly RootTypeMapperInterface $next,
        private readonly DocBlockFactory $docBlockFactory,
        private readonly ClassFinder $classFinder,
        private readonly ClassFinderComputedCache $classFinderComputedCache,
        private readonly DescriptionResolver $descriptionResolver,
        private readonly DirectiveRegistry $directiveRegistry,
        private readonly DirectiveAstBuilder $directiveAstBuilder,
    ) {
    }

    /** @param (OutputType&GraphQLType)|null $subType */
    public function toGraphQLOutputType(
        Type $type,
        OutputType|null $subType,
        ReflectionMethod|ReflectionProperty $reflector,
        DocBlock $docBlockObj,
    ): OutputType&GraphQLType {
        $result = $this->map($type);
        return $result ?? $this->next->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
    }

    /**
     * Maps into the appropriate InputType
     */
    public function toGraphQLInputType(
        Type $type,
        InputType|null $subType,
        string $argumentName,
        ReflectionMethod|ReflectionProperty $reflector,
        DocBlock $docBlockObj,
    ): InputType&GraphQLType
    {
        $result = $this->map($type);
        if ($result === null) {
            return $this->next->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);
        }

        return $result;
    }

    private function map(Type $type): EnumType|null
    {
        if (! $type instanceof Object_) {
            return null;
        }
        $fqsen = $type->getFqsen();
        if ($fqsen === null) {
            return null;
        }

        /** @var class-string<object> $enumClass */
        $enumClass = (string) $fqsen;

        return $this->mapByClassName($enumClass);
    }

    /** @param class-string $enumClass */
    private function mapByClassName(string $enumClass): EnumType|null
    {
        if (! enum_exists($enumClass)) {
            return null;
        }
        /** @var class-string<UnitEnum> $enumClass */
        $enumClass = ltrim($enumClass, '\\');
        if (isset($this->cacheByClass[$enumClass])) {
            return $this->cacheByClass[$enumClass];
        }

        $reflectionEnum = new ReflectionEnum($enumClass);

        $typeAttribute = AttributeReader::first($reflectionEnum, TypeAttribute::class);
        $typeName = $typeAttribute?->getName() ?? $reflectionEnum->getShortName();

        // Expose values instead of names if specifically configured to and if enum is string-backed
        $useValues = $typeAttribute !== null
            && $typeAttribute->useEnumValues()
            && $reflectionEnum->isBacked()
            && (string) $reflectionEnum->getBackingType() === 'string';

        $enumDescription = $this->descriptionResolver->resolve(
            $typeAttribute?->getDescription(),
            $this->descriptionResolver->isDocblockFallbackEnabled()
                ? ($this->docBlockFactory->create($reflectionEnum)->getSummary() ?: null)
                : null,
        );

        /** @var list<ExposedEnumCase> $exposedCases */
        $exposedCases = [];
        /** @var array<string, list<DirectiveNode>> $valueDirectiveNodes */
        $valueDirectiveNodes = [];

        foreach ($reflectionEnum->getCases() as $reflectionEnumCase) {
            // Read for a hidden case too, so a directive misplaced on one is still refused.
            $valueDirectives = $this->directiveRegistry->directivesOn($reflectionEnumCase, EnumValueDirective::class);

            // Without #[EnumValue] the case is hidden: its directives' hooks don't run and it gets no AST node.
            $attribute = AttributeReader::first($reflectionEnumCase, EnumValue::class);
            if ($attribute === null) {
                continue;
            }

            $exposedCase = $this->createExposedCase($reflectionEnumCase, $attribute);
            $caseName = $exposedCase->case->name;

            foreach ($valueDirectives as $directive) {
                if (! $directive instanceof BehavioralEnumValueDirective) {
                    continue;
                }

                $result = $directive->applyToEnumValue($exposedCase);
                if ($result->case !== $exposedCase->case) {
                    throw InvalidDirectiveException::changedEnumCase(
                        $directive::class,
                        $enumClass . '::' . $caseName,
                        $result->case::class . '::' . $result->case->name,
                    );
                }
                $exposedCase = $result;
            }
            if ($valueDirectives !== []) {
                $valueDirectiveNodes[$caseName] = $this->directiveAstBuilder->buildDirectiveNodes($valueDirectives);
            }

            $exposedCases[] = $exposedCase;
        }

        if ($exposedCases === []) {
            throw CannotMapTypeException::createForEnumWithoutValues($enumClass);
        }

        $type = new EnumType($exposedCases, $typeName, $enumDescription, $useValues, $valueDirectiveNodes);

        $typeDirectives = $this->directiveRegistry->directivesOn($reflectionEnum, EnumTypeDirective::class);
        foreach ($typeDirectives as $directive) {
            if (! $directive instanceof BehavioralEnumTypeDirective) {
                continue;
            }

            $type = $directive->applyToEnumType($type);
            if ($type->name !== $typeName) {
                throw InvalidDirectiveException::renamedEnumType($directive::class, $typeName, $type->name);
            }
        }
        if ($typeDirectives !== []) {
            $type->astNode = DirectiveAstBuilder::buildEnumTypeDefinitionNode(
                $type->name,
                $this->directiveAstBuilder->buildDirectiveNodes($typeDirectives),
            );
        }

        return $this->cacheByName[$type->name] = $this->cacheByClass[$enumClass] = $type;
    }

    private function createExposedCase(ReflectionEnumUnitCase $reflectionEnumCase, EnumValue $attribute): ExposedEnumCase
    {
        $docBlock = $this->docBlockFactory->create($reflectionEnumCase);

        $description = $this->descriptionResolver->resolve($attribute->description, $docBlock->getSummary() ?: null);

        // An explicit reason wins over the @deprecated tag; an empty string deliberately clears the tag.
        if ($attribute->deprecationReason !== null) {
            $deprecationReason = $attribute->deprecationReason === '' ? null : $attribute->deprecationReason;
        } else {
            $deprecation = $docBlock->getTagsByName('deprecated')[0] ?? null;
            $deprecationReason = $deprecation === null ? null : (string) $deprecation;
        }

        return new ExposedEnumCase($reflectionEnumCase->getValue(), $description, $deprecationReason);
    }

    private function getTypeName(ReflectionClass $reflectionClass): string
    {
        $typeAttribute = AttributeReader::first($reflectionClass, TypeAttribute::class);

        return $typeAttribute?->getName() ?? $reflectionClass->getShortName();
    }

    /**
     * Returns a GraphQL type by name.
     * If this root type mapper can return this type in "toGraphQLOutputType" or "toGraphQLInputType", it should
     * also map these types by name in the "mapNameToType" method.
     *
     * @param string $typeName The name of the GraphQL type
     */
    public function mapNameToType(string $typeName): NamedType&GraphQLType
    {
        // An enum that a field has already mapped answers first.
        if (isset($this->cacheByName[$typeName])) {
            return $this->cacheByName[$typeName];
        }

        $classNames = $this->getNameToClassMapping()[$typeName] ?? null;
        if ($classNames === null) {
            return $this->next->mapNameToType($typeName);
        }

        if (count($classNames) > 1) {
            throw TypeNotFoundException::createForMistake($typeName, DuplicateMappingException::createForTypeName($typeName, $classNames[0], $classNames[1]));
        }

        try {
            $type = $this->mapByClassName($classNames[0]);
        } catch (CannotMapTypeException | InvalidDirectiveException $e) {
            throw TypeNotFoundException::createForMistake($typeName, $e);
        }
        assert($type !== null);

        return $type;
    }

    /**
     * The enums of the defined namespaces that are declared for the schema, by GraphQL name.
     *
     * A plain PHP enum, with no #[Type] and no case with #[EnumValue], is left out: it would answer for the type that
     * has its name. Two enums under one name are both kept, and refused when that name is looked up.
     *
     * @return array<string, non-empty-list<enum-string>>
     */
    private function getNameToClassMapping(): array
    {
        $this->nameToClassMapping ??= $this->classFinderComputedCache->compute(
            $this->classFinder,
            'enum_name_to_classes',
            function (ReflectionClass $classReflection): array|null {
                $className = $classReflection->getName();
                if (! enum_exists($className) || ! self::isDeclaredForSchema(new ReflectionEnum($className))) {
                    return null;
                }

                return [$this->getTypeName($classReflection) => $className];
            },
            static fn (array $entries): array => self::classesByName($entries),
        );

        return $this->nameToClassMapping;
    }

    /**
     * @param array<string, array<string, enum-string>|null> $entries By file: the name and class of its enum
     *
     * @return array<string, non-empty-list<enum-string>>
     */
    private static function classesByName(array $entries): array
    {
        $classes = [];

        foreach (array_filter($entries) as $entry) {
            foreach ($entry as $typeName => $className) {
                // In dev mode a class reached by two paths is found twice.
                if (in_array($className, $classes[$typeName] ?? [], true)) {
                    continue;
                }

                $classes[$typeName][] = $className;
            }
        }

        return $classes;
    }

    private static function isDeclaredForSchema(ReflectionEnum $reflectionEnum): bool
    {
        AttributeReader::refuseOldNames($reflectionEnum);
        // Only whether the attribute is there: building it here would let one broken enum stop every lookup by name.
        if ($reflectionEnum->getAttributes(TypeAttribute::class, ReflectionAttribute::IS_INSTANCEOF) !== []) {
            return true;
        }

        foreach ($reflectionEnum->getCases() as $reflectionEnumCase) {
            AttributeReader::refuseOldNames($reflectionEnumCase);
            if ($reflectionEnumCase->getAttributes(EnumValue::class, ReflectionAttribute::IS_INSTANCEOF) !== []) {
                return true;
            }
        }

        return false;
    }
}
