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
use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations\EnumValue;
use TheCodingMachine\GraphQLite\Annotations\Type as TypeAnnotation;
use TheCodingMachine\GraphQLite\Directives\BehavioralEnumTypeDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralEnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveAstBuilder;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Types\EnumType;
use TheCodingMachine\GraphQLite\Types\ExposedEnumCase;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use UnitEnum;

use function array_filter;
use function array_merge;
use function array_values;
use function assert;
use function enum_exists;
use function ltrim;

/**
 * Maps an enum class to a GraphQL type (only available in PHP>=8.1)
 */
class EnumTypeMapper implements RootTypeMapperInterface
{
    /** @var array<class-string<UnitEnum>, EnumType> */
    private array $cacheByClass = [];
    /** @var array<string, EnumType> */
    private array $cacheByName = [];
    /** @var array<string, class-string<UnitEnum>> */
    private array $nameToClassMapping;

    /** Built by {@see \TheCodingMachine\GraphQLite\SchemaFactory}. */
    public function __construct(
        private readonly RootTypeMapperInterface $next,
        private readonly AnnotationReader $annotationReader,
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

        $typeAnnotation = $this->annotationReader->getTypeAnnotation($reflectionEnum);
        $typeName = $typeAnnotation?->getName() ?? $reflectionEnum->getShortName();

        // Expose values instead of names if specifically configured to and if enum is string-backed
        $useValues = $typeAnnotation !== null
            && $typeAnnotation instanceof TypeAnnotation
            && $typeAnnotation->useEnumValues()
            && $reflectionEnum->isBacked()
            && (string) $reflectionEnum->getBackingType() === 'string';

        $explicitEnumDescription = $typeAnnotation instanceof TypeAnnotation
            ? $typeAnnotation->getDescription()
            : null;

        $enumDescription = $this->descriptionResolver->resolve(
            $explicitEnumDescription,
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
            $valueDirectives = $this->directiveRegistry->enumValueDirectives($reflectionEnumCase);

            // Without #[EnumValue] the case is hidden: its directives' hooks don't run and it gets no AST node.
            $attribute = $this->annotationReader->getEnumValueAnnotation($reflectionEnumCase);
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

        $typeDirectives = $this->directiveRegistry->enumTypeDirectives($reflectionEnum);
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
        $typeAnnotation = $this->annotationReader->getTypeAnnotation($reflectionClass);

        return $typeAnnotation?->getName() ?? $reflectionClass->getShortName();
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
        // This is a hack to make sure "$schema->assertValid()" returns true.
        // The mapNameToType will fail if the mapByClassName method was not called before.
        // This is actually not an issue in real life scenarios where enum types are never queried by type name.
        if (isset($this->cacheByName[$typeName])) {
            return $this->cacheByName[$typeName];
        }

        $nameToClassMapping = $this->getNameToClassMapping();
        if (isset($this->nameToClassMapping[$typeName])) {
            $className = $nameToClassMapping[$typeName];
            $type = $this->mapByClassName($className);
            assert($type !== null);
            return $type;
        }

        return $this->next->mapNameToType($typeName);
    }

    /**
     * Go through all classes in the defined namespaces and loads the cache.
     *
     * @return array<string, class-string<UnitEnum>>
     */
    private function getNameToClassMapping(): array
    {
        $this->nameToClassMapping ??= $this->classFinderComputedCache->compute(
            $this->classFinder,
            'enum_name_to_class',
            function (ReflectionClass $classReflection): array|null {
                $className = $classReflection->getName();
                if (! enum_exists($className)) {
                    return null;
                }

                return [$this->getTypeName($classReflection) => $className];
            },
            static fn (array $entries) => array_merge(...array_values(array_filter($entries))),
        );

        return $this->nameToClassMapping;
    }
}
