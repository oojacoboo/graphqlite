<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Root;

use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\NullableType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type as GraphQLType;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Object_;
use Porpaginas\Result;
use ReflectionMethod;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Attributes\Cost;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\FailedResolvingInputType;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\PorpaginasMissingParameterException;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Middlewares\CostFieldMiddleware;
use TheCodingMachine\GraphQLite\TypeRegistry;

use function is_a;
use function ltrim;
use function str_starts_with;
use function strlen;
use function substr;

/** Maps a Porpaginas result, such as `Result|Item[]`, to a generated type with the items and their total count */
final class PorpaginasTypeMapper implements RootTypeMapperInterface
{
    private const string NAME_PREFIX = 'PorpaginasResult_';

    /** @var array<string, ObjectType> */
    private array $types = [];

    public function __construct(
        private readonly RootTypeMapperInterface $next,
        private readonly RecursiveTypeMapperInterface $recursiveTypeMapper,
        private readonly TypeRegistry $typeRegistry,
    ) {
    }

    /**
     * @param (OutputType&GraphQLType)|null $subType
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function toGraphQLOutputType(Type $type, OutputType|null $subType, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): OutputType&GraphQLType
    {
        if (! $this->isUnmappedResult($type)) {
            return $this->next->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
        }

        return $this->getResultType($subType ?? throw PorpaginasMissingParameterException::noSubType());
    }

    public function toGraphQLInputType(Type $type, InputType|null $subType, string $argumentName, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): InputType&GraphQLType
    {
        return $this->next->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);
    }

    public function mapNameToType(string $typeName): NamedType&GraphQLType
    {
        try {
            // First, because a type of the application may have the prefix in its name
            return $this->next->mapNameToType($typeName);
        } catch (TypeNotFoundException $e) {
            if (! str_starts_with($typeName, self::NAME_PREFIX) || $e->getMistake() !== null) {
                throw $e;
            }
        }

        $itemTypeName = substr($typeName, strlen(self::NAME_PREFIX));
        try {
            $itemType = $this->recursiveTypeMapper->mapNameToType($itemTypeName);
        } catch (FailedResolvingInputType | InvalidDirectiveException $e) {
            throw TypeNotFoundException::createForMistake($typeName, $e);
        }
        if (! $itemType instanceof OutputType) {
            throw TypeNotFoundException::createForMistake($typeName, CannotMapTypeException::mustBeOutputType($itemTypeName));
        }

        return $this->getResultType($itemType);
    }

    /** Whether the type is a result class without a GraphQL type of its own; the generic `Result<Item>` is a list */
    private function isUnmappedResult(Type $type): bool
    {
        if (! $type instanceof Object_ || $type instanceof Generic) {
            return false;
        }

        $className = ltrim((string) $type->getFqsen(), '\\');

        return is_a($className, Result::class, true)
            && $this->recursiveTypeMapper->findClosestMatchingParent($className) !== $className;
    }

    private function getResultType(OutputType&GraphQLType $itemType): ObjectType
    {
        if (! $itemType instanceof NamedType) {
            throw new GraphQLRuntimeException('The items of a Porpaginas result cannot be of type "' . $itemType->toString() . '".');
        }

        $typeName = self::NAME_PREFIX . $itemType->name();
        if (isset($this->types[$typeName])) {
            return $this->types[$typeName];
        }

        // Not a mutable type, so that #[ExtendType(name:)] on it is refused instead of ignored
        $type = new ObjectType([
            'name' => $typeName,
            'fields' => static fn (): array => [
                'items' => [
                    'type' => GraphQLType::nonNull(GraphQLType::listOf($itemType instanceof NullableType ? GraphQLType::nonNull($itemType) : $itemType)),
                    'args' => [
                        'limit' => GraphQLType::int(),
                        'offset' => GraphQLType::int(),
                    ],
                    'complexity' => static fn (int $childrenComplexity, array $args): int => CostFieldMiddleware::calculateComplexity(new Cost(multipliers: ['limit']), $childrenComplexity, $args),
                    'resolve' => static function (Result $root, array $args) {
                        if (! isset($args['limit']) && isset($args['offset'])) {
                            throw PorpaginasMissingParameterException::missingLimit();
                        }

                        return isset($args['limit']) ? $root->take($args['offset'] ?? 0, $args['limit']) : $root;
                    },
                ],
                'count' => [
                    'type' => GraphQLType::int(),
                    'description' => 'The total count of items.',
                    'resolve' => static fn (Result $root) => $root->count(),
                ],
            ],
        ]);
        $this->typeRegistry->registerType($type);

        return $this->types[$typeName] = $type;
    }
}
