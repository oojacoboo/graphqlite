<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Root;

use Closure;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\NullableType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type as GraphQLType;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Null_;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Reflection\Types\Void_;
use ReflectionMethod;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputObjectType;
use TheCodingMachine\GraphQLite\Types\VoidType;
use TheCodingMachine\GraphQLite\Undefined;

use function array_filter;
use function array_map;
use function array_values;
use function count;
use function iterator_to_array;
use function ltrim;

/** The first root type mapper: takes null, void, closures and {@see Undefined} out of a type, and makes a type without null non-null */
class NullableTypeMapperAdapter implements RootTypeMapperInterface
{
    private static VoidType|null $voidType = null;

    public function __construct(
        private readonly RootTypeMapperInterface $next,
    )
    {
    }

    public function toGraphQLOutputType(Type $type, OutputType|GraphQLType|null $subType, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): OutputType&GraphQLType
    {
        $isNullable = $this->isNullable($type);
        $type = self::getNonNullableType($type) ?? throw CannotMapTypeException::createForNull();

        // Any string may name a function, so a returned string could not be told from a callable
        if ($type instanceof Callable_) {
            throw CannotMapTypeException::createForUnexpectedCallable();
        }

        if ($type instanceof Void_) {
            return self::getVoidType();
        }

        $returnType = self::getClosureReturnType($type);
        if ($returnType !== null) {
            return $this->toGraphQLOutputType($isNullable ? new Nullable($returnType) : $returnType, null, $reflector, $docBlockObj);
        }

        $graphQlType = $this->next->toGraphQLOutputType($type, $subType, $reflector, $docBlockObj);

        if ($graphQlType instanceof NonNull) {
            throw CannotMapTypeException::createForNonNullReturnByTypeMapper();
        }

        if (! $isNullable && $graphQlType instanceof NullableType) {
            $graphQlType = GraphQLType::nonNull($graphQlType);
        }

        return $graphQlType;
    }

    public function toGraphQLInputType(Type $type, InputType|null $subType, string $argumentName, ReflectionMethod|ReflectionProperty $reflector, DocBlock $docBlockObj): InputType&GraphQLType
    {
        $type = self::replaceUndefinedWith($type);
        $isNullable = $this->isNullable($type);
        $type = self::getNonNullableType($type) ?? throw CannotMapTypeException::createForNull();

        if ($type instanceof Void_) {
            throw CannotMapTypeException::mustBeOutputType(self::getVoidType()->name);
        }

        if ($type instanceof Callable_) {
            throw CannotMapTypeException::createForClosureAsInput();
        }

        $graphQlType = $this->next->toGraphQLInputType($type, $subType, $argumentName, $reflector, $docBlockObj);

        // The type is non-nullable if the PHP argument is non-nullable
        // There is an exception: if the PHP argument is non-nullable but points to a factory that can called without passing any argument,
        // then, the input type is nullable (and we can still create an empty object).
        if (! $isNullable && $graphQlType instanceof NullableType) {
            if (! ($graphQlType instanceof ResolvableMutableInputObjectType) || $graphQlType->isInstantiableWithoutParameters() !== true) {
                $graphQlType = GraphQLType::nonNull($graphQlType);
            }
        }

        return $graphQlType;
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
        return $typeName === self::getVoidType()->name ? self::getVoidType() : $this->next->mapNameToType($typeName);
    }

    private static function getVoidType(): VoidType
    {
        return self::$voidType ??= new VoidType();
    }

    /** What a closure such as `Closure(): Item` returns, or null when the type is not one closure */
    private static function getClosureReturnType(Type $type): Type|null
    {
        $members = $type instanceof Compound ? iterator_to_array($type) : [$type];
        $isClosure = false;
        $signature = null;
        foreach ($members as $member) {
            if ($member instanceof Callable_) {
                $signature = $member;
            } elseif ($member instanceof Object_ && (string) $member->getFqsen() === '\\' . Closure::class) {
                $isClosure = true;
            }
        }

        // The native type gives the class and the docblock the signature; with a third member it is a union
        if (! $isClosure || count($members) > 2) {
            return null;
        }

        $returnType = $signature?->getReturnType();
        if ($signature === null || $returnType === null) {
            throw CannotMapTypeException::createForMissingClosureReturnType();
        }
        if ($signature->getParameters()) {
            throw CannotMapTypeException::createForUnexpectedClosureParameters();
        }

        return $returnType;
    }

    private function isNullable(Type $docBlockTypeHint): bool
    {
        if ($docBlockTypeHint instanceof Null_ || $docBlockTypeHint instanceof Nullable) {
            return true;
        }

        if ($docBlockTypeHint instanceof Compound) {
            foreach ($docBlockTypeHint as $type) {
                if ($this->isNullable($type)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Reduces a type to its non-nullable form: strips `Nullable`/`Null_` wrappers and, for a Compound,
     * drops every null member. Returns the single remaining type, a Compound of the survivors when more
     * than one remains, or null when the type was purely null.
     */
    public static function getNonNullableType(Type $type): Type|null
    {
        if ($type instanceof Null_) {
            return null;
        }
        if ($type instanceof Nullable) {
            return self::getNonNullableType($type->getActualType());
        }
        if ($type instanceof Compound) {
            $types = array_map([self::class, 'getNonNullableType'], iterator_to_array($type));
            // Remove null values
            $types = array_values(array_filter($types));
            if (count($types) > 1) {
                return new Compound($types);
            }

            return $types[0] ?? null;
        }

        return $type;
    }

    /**
     * Replaces types like this: `int|Undefined` to `int|null`
     */
    public static function replaceUndefinedWith(Type $type, Type $replaceWith = new Null_()): Type
    {
        if ($type instanceof Object_ && ltrim((string) $type->getFqsen(), '\\') === Undefined::class) {
            return $replaceWith;
        }

        if ($type instanceof Nullable) {
            return new Nullable(self::replaceUndefinedWith($type->getActualType(), $replaceWith));
        }

        if ($type instanceof Compound) {
            $types = array_map(static fn (Type $type) => self::replaceUndefinedWith($type, $replaceWith), iterator_to_array($type));

            return new Compound(array_values($types));
        }

        return $type;
    }

    public static function containsUndefined(Type $type): bool
    {
        return (string) $type !== (string) self::replaceUndefinedWith($type);
    }
}
