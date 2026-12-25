<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Root;

use Closure;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type as GraphQLType;
use Iterator;
use IteratorAggregate;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\Null_;
use phpDocumentor\Reflection\Types\Object_;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use Throwable;

use function assert;
use function count;
use function is_a;
use function iterator_to_array;
use function sprintf;

/**
 * This root type mapper is used when one of the types (in a compound type) is an iterator.
 * In this case, if the other types are arrays, they are passed as subTypes. For instance: ResultIterator|User[] => ResultIterator<User>
 *
 * @deprecated In GraphQLite 9 {@see CompoundTypeMapper} does its work.
 */
class IteratorTypeMapper implements RootTypeMapperInterface
{
    public function __construct(private readonly RootTypeMapperInterface $next, private readonly RootTypeMapperInterface $topRootTypeMapper)
    {
    }

    public function toGraphQLOutputType(Type $type, OutputType|null $subType, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): OutputType&GraphQLType
    {
        if (! $type instanceof Compound) {
            try {
                return $this->next->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
            } catch (CannotMapTypeException $e) {
                // A `Generic` like `\ArrayObject<int, User>` already provides its item type
                if ($type instanceof Object_ && ! $type instanceof Generic) {
                    /** @var class-string<object> $fqcn */
                    $fqcn = (string) $type->getFqsen();
                    $refClass = new ReflectionClass($fqcn);
                    // Note : $refClass->isIterable() is only accessible in PHP 7.2
                    if ($refClass->isIterable()) {
                        throw CannotMapTypeException::createForMissingIteratorValue($fqcn, $e);
                    }
                }
                throw $e;
            }
        }

        $result = $this->toGraphQLType($type, function (Type $type, OutputType|null $subType) use ($reflector, $docBlockObj) {
            return $this->topRootTypeMapper->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
        }, true);

        if ($result === null) {
            return $this->next->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);
        }
        assert($result instanceof OutputType);
        assert(! $result instanceof NonNull);
        if ($this->leavesOutMembers($type) && ! $this->hasOneOutputType($type, $result, $reflector, $docBlockObj)) {
            Deprecation::once(sprintf(
                'The %s %s of %s is published as "%s", leaving out its other members. GraphQLite 9 publishes a union of '
                . 'all of them or refuses it. Return one type, or set outputType.',
                $reflector instanceof ReflectionProperty ? 'type' : 'return type',
                $type,
                self::describe($reflector),
                $result->toString(),
            ));
        }

        return $result;
    }

    public function toGraphQLInputType(Type $type, InputType|null $subType, string $argumentName, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): InputType&GraphQLType
    {
        if (! $type instanceof Compound) {
            //try {
            return $this->next->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);

            /*} catch (CannotMapTypeException $e) {
                $this->throwIterableMissingTypeHintException($e, $type);
            }*/
        }

        $result = $this->toGraphQLType($type, function (Type $type, InputType|null $subType) use ($reflector, $docBlockObj, $argumentName) {
            $topType = $this->topRootTypeMapper->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);
            if ($topType instanceof NonNull) {
                $topType = $topType->getWrappedType();
            }
            return $topType;
        }, false);
        if ($result === null) {
            return $this->next->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);
        }
        assert($result instanceof InputType);
        if ($this->leavesOutMembers($type)) {
            Deprecation::once(sprintf(
                '%s has type %s and is published as "%s". GraphQLite 9 refuses it as an input union. Keep one '
                . 'class, or one class and one array. The native type and the docblock are read together: if the native type '
                . 'already has the array, name only the class in the docblock. Write a native iterable|null as ?iterable.',
                $reflector instanceof ReflectionProperty
                    ? 'Property ' . self::describe($reflector)
                    : 'Parameter $' . $argumentName . ' of ' . self::describe($reflector),
                $type,
                $result->toString(),
            ));
        }

        return $result;
    }

    /**
     * Whether a compound with an iterable class has more members than the class and the array of its items
     *
     * @param Compound<Type> $type
     */
    private function leavesOutMembers(Compound $type): bool
    {
        $members = self::membersInVersion9($type);
        if (count($members) !== 2) {
            return count($members) > 2;
        }

        return $this->getTypeInArray($members[0]) === null && $this->getTypeInArray($members[1]) === null;
    }

    /**
     * Whether the compound is a class with a parent or child of the same GraphQL type, which GraphQLite 9 publishes once
     *
     * @param Compound<Type> $type
     */
    private function hasOneOutputType(Compound $type, OutputType&GraphQLType $result, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): bool
    {
        $members = self::membersInVersion9($type);
        if (count($members) !== 2) {
            return false;
        }

        foreach ($members as $member) {
            if (! $member instanceof Object_ || $member instanceof Generic) {
                return false;
            }
        }

        [$first, $second] = [(string) $members[0], (string) $members[1]];
        if (! is_a($first, $second, true) && ! is_a($second, $first, true)) {
            return false;
        }

        foreach ($members as $member) {
            try {
                $memberType = $this->topRootTypeMapper->toGraphQLOutputType($member, null, $reflector, $docBlockObj);
            } catch (Throwable) {
                // The class left out was not mapped before, so an error in it must not stop the build.
                return false;
            }

            if (GraphQLType::getNullableType($memberType) !== $result) {
                return false;
            }
        }

        return true;
    }

    /**
     * The members that GraphQLite 9 makes a union of: it drops null and every iterable
     *
     * @param Compound<Type> $type
     *
     * @return list<Type>
     */
    private static function membersInVersion9(Compound $type): array
    {
        $members = [];
        foreach ($type as $member) {
            if ($member instanceof Null_ || $member instanceof Iterable_) {
                continue;
            }

            $members[] = $member;
        }

        return $members;
    }

    private static function describe(ReflectionMethod|ReflectionProperty $reflector): string
    {
        return $reflector->getDeclaringClass()->getName() . '::'
            . ($reflector instanceof ReflectionProperty ? '$' . $reflector->getName() : $reflector->getName() . '()');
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
        // TODO: how to handle this? Do we need?
        return $this->next->mapNameToType($typeName);
    }

    /**
     * Resolves a list type.
     */
    private function getTypeInArray(Type $typeHint): Type|null
    {
        if (! $typeHint instanceof Array_) {
            return null;
        }

        return $typeHint->getValueType();
    }

    /**
     * @param Compound<Type> $type
     *
     * @return (OutputType&GraphQLType)|(InputType&GraphQLType)|null
     */
    private function toGraphQLType(Compound $type, Closure $topToGraphQLType, bool $isOutputType): GraphQLType|null
    {
        $types = iterator_to_array($type);

        $iteratorType = $this->splitIteratorFromOtherTypes($types);
        if ($iteratorType === null) {
            return null;
        }

        $unionTypes = [];
        $lastException = null;
        foreach ($types as $singleDocBlockType) {
            try {
                $singleDocBlockType = $this->getTypeInArray($singleDocBlockType);
                if ($singleDocBlockType !== null) {
                    $subGraphQlType = $topToGraphQLType($singleDocBlockType, null);
                    //$subGraphQlType = $this->toGraphQlType($singleDocBlockType, null, false, $refMethod, $docBlockObj);

                    // By convention, we trim the NonNull part of the "$subGraphQlType"
                    if ($subGraphQlType instanceof NonNull) {
                        $subGraphQlType = $subGraphQlType->getWrappedType();
                        assert($subGraphQlType instanceof OutputType);
                    }
                } else {
                    $subGraphQlType = null;
                }

                $unionTypes[] = $topToGraphQLType($iteratorType, $subGraphQlType);
            } catch (CannotMapTypeExceptionInterface $e) {
                // We have several types. It is ok not to be able to match one.
                $lastException = $e;

                if ($singleDocBlockType !== null && $isOutputType) {
                    // The type is an array (like User[]). Let's use that.
                    $valueType = $topToGraphQLType($singleDocBlockType, null);
                    if ($valueType !== null) {
                        $unionTypes[] = new ListOfType($valueType);
                    }
                }
            }
        }

        if (empty($unionTypes) && $lastException !== null) {
            // We have an issue, let's try without the subType
            try {
                $result = $topToGraphQLType($iteratorType, null);
            } catch (CannotMapTypeExceptionInterface) {
                // Still an issue? Let's rethrow the previous exception.
                throw $lastException;
            }

            return $result;

            //return $this->mapDocBlockType($type, $docBlockType, $isNullable, false, $refMethod, $docBlockObj);
        }

        if (count($unionTypes) === 1) {
            $graphQlType = $unionTypes[0];
            if ($graphQlType instanceof NonNull) {
                $graphQlType = $graphQlType->getWrappedType();
            }
            /*} elseif ($isOutputType) {
                // This clearly cannot work. We are only gathering types from arrays and we cannot join arrays (I think)
                $graphQlType = new UnionType($unionTypes, $this->recursiveTypeMapper);
                $graphQlType = $this->typeRegistry->getOrRegisterType($graphQlType);
                assert(($graphQlType instanceof OutputType))*/
        } else {
            // There are no union input types. Something went wrong.
            $graphQlType = null;
        }

        return $graphQlType;
    }

    /**
     * Removes the iterator type from $types
     *
     * @param Type[] $types
     */
    private function splitIteratorFromOtherTypes(array &$types): Type|null
    {
        foreach ($types as $key => $singleDocBlockType) {
            if (! ($singleDocBlockType instanceof Object_) || $singleDocBlockType instanceof Generic) {
                continue;
            }

            /** @var class-string<object> $fqcn */
            $fqcn     = (string) $singleDocBlockType->getFqsen();
            $refClass = new ReflectionClass($fqcn);
            if (! $refClass->implementsInterface(Iterator::class) && ! $refClass->implementsInterface(IteratorAggregate::class)) {
                continue;
            }

            // One of the classes in the compound is an iterator. Remove it and let the caller
            // test the remaining values as potential subTypes.
            unset($types[$key]);

            return $singleDocBlockType;
        }

        return null;
    }
}
