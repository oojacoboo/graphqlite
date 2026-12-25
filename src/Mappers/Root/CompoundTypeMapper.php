<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Root;

use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type as GraphQLType;
use InvalidArgumentException;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\Object_;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\NamingStrategyInterface;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\UnionType;
use Traversable;

use function array_filter;
use function array_map;
use function array_values;
use function assert;
use function count;
use function is_a;
use function iterator_to_array;
use function ltrim;

/** Maps types with several members: an iterable class with its items, such as `Result|Item[]`, and unions of classes */
class CompoundTypeMapper implements RootTypeMapperInterface
{
    public function __construct(
        private readonly RootTypeMapperInterface $next,
        private readonly RootTypeMapperInterface $topRootTypeMapper,
        private readonly NamingStrategyInterface $namingStrategy,
        private readonly TypeRegistry $typeRegistry,
        private readonly RecursiveTypeMapperInterface $recursiveTypeMapper,
    ) {
    }

    public function toGraphQLOutputType(Type $type, OutputType|null $subType, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): OutputType&GraphQLType
    {
        if (! $type instanceof Compound) {
            return $this->next->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
        }

        $allMembers = iterator_to_array($type);
        if ($allMembers === []) {
            throw new InvalidArgumentException();
        }

        $members = self::withoutIterable($allMembers);
        if ($members === []) {
            throw new RuntimeException('Iterable compound type cannot be alone in the compound.');
        }

        $iterator = self::findIterator($members);
        $itemType = self::findItemType($members);
        // One iterable class and one array, like `Result|Item[]`: the array says what the class contains
        if (count($members) === 2 && $iterator !== null && $itemType !== null) {
            return $this->mapIterator($iterator, $itemType, $reflector, $docBlockObj);
        }

        $unionTypes = [];
        foreach ($members as $member) {
            $memberType = $this->topRootTypeMapper->toGraphQLOutputType($member, null, $reflector, $docBlockObj);
            // By name, since two members can have one type: `Page|Page<Item>`, or a class and a child class without a type
            $unionTypes[$memberType->toString()] = $memberType;
        }

        $mappedTypes = array_values(array_map(GraphQLType::getNullableType(...), $unionTypes));
        $mappedType = $mappedTypes[0];
        if (count($mappedTypes) > 1) {
            $objectTypes = array_values(array_filter($mappedTypes, static fn (GraphQLType $type): bool => $type instanceof ObjectType));
            if (count($objectTypes) !== count($mappedTypes)) {
                throw CannotMapTypeException::createForBadTypeInUnion($unionTypes);
            }

            $mappedType = $this->typeRegistry->getOrRegisterType(new UnionType($objectTypes, $this->recursiveTypeMapper, $this->namingStrategy));
        }

        // `iterable|Item` cannot be a list, but an iterable class may have a type of its own
        $isIteratorAlone = count($members) === 1 && $iterator !== null;
        if (count($members) !== count($allMembers) && ! $isIteratorAlone && ! $mappedType instanceof ListOfType) {
            throw CannotMapTypeException::createForBadTypeInUnionWithIterable($mappedType);
        }

        assert($mappedType instanceof OutputType);

        return $mappedType;
    }

    /** Maps an iterable class for the given items, to a list of them when the class has no type */
    private function mapIterator(Object_ $iterator, Type $itemType, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): OutputType&GraphQLType
    {
        $mappedItemType = $this->topRootTypeMapper->toGraphQLOutputType($itemType, null, $reflector, $docBlockObj);
        $subType = GraphQLType::getNullableType($mappedItemType);
        assert($subType instanceof OutputType);

        try {
            return $this->next->toGraphQLOutputType($iterator, $subType, $reflector, $docBlockObj);
        } catch (CannotMapTypeExceptionInterface) {
            return GraphQLType::listOf($mappedItemType);
        }
    }

    public function toGraphQLInputType(Type $type, InputType|null $subType, string $argumentName, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): InputType&GraphQLType
    {
        if (! $type instanceof Compound) {
            return $this->next->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);
        }

        $members = self::withoutIterable(iterator_to_array($type));
        $iterator = self::findIterator($members);
        $itemType = self::findItemType($members);
        // The GraphQL spec has no input unions; an iterable class and one array are a single type
        if ($iterator === null || count($members) !== ($itemType === null ? 1 : 2)) {
            throw CannotMapTypeException::createForInputUnionType($type);
        }

        $itemInputType = null;
        if ($itemType !== null) {
            try {
                $itemInputType = GraphQLType::getNullableType($this->topRootTypeMapper->toGraphQLInputType($itemType, null, $argumentName, $reflector, $docBlockObj));
                assert($itemInputType instanceof InputType);
            } catch (CannotMapTypeExceptionInterface) {
                // A factory can make the class from something else than its items
            }
        }

        return $this->next->toGraphQLInputType($iterator, $itemInputType, $argumentName, $reflector, $docBlockObj);
    }

    /**
     * @param array<int, Type> $members
     *
     * @return list<Type>
     */
    private static function withoutIterable(array $members): array
    {
        return array_values(array_filter($members, static fn (Type $member): bool => ! $member instanceof Iterable_));
    }

    /**
     * The first iterable class; a generic one, like `ArrayObject<int, User>`, already names its items
     *
     * @param list<Type> $members
     */
    private static function findIterator(array $members): Object_|null
    {
        foreach ($members as $member) {
            if ($member instanceof Object_ && ! $member instanceof Generic && is_a(ltrim((string) $member->getFqsen(), '\\'), Traversable::class, true)) {
                return $member;
            }
        }

        return null;
    }

    /** @param list<Type> $members */
    private static function findItemType(array $members): Type|null
    {
        foreach ($members as $member) {
            if ($member instanceof Array_) {
                return $member->getValueType();
            }
        }

        return null;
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
        return $this->next->mapNameToType($typeName);
    }
}
