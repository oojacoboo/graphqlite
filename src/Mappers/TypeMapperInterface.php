<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

/**
 * Maps a PHP class to a GraphQL type
 *
 * A mapper that also adds to types implements {@see TypeExtenderInterface} too.
 *
 * @unstable See https://graphqlite.thecodingmachine.io/docs/semver.html
 */
interface TypeMapperInterface
{
    /**
     * Returns every class that mapClassToType() answers for.
     *
     * @return array<int, class-string<object>>
     */
    public function getSupportedClasses(): array;

    /**
     * Returns the output type of a class, or null when this mapper does not map it. Parent classes are not looked at.
     *
     * @param class-string<object> $className
     *
     * @return MutableObjectType|MutableInterfaceType|null
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToType(string $className): MutableInterface|null;

    /**
     * Returns the input type of a class, or null when this mapper does not map it. Parent classes are not looked at.
     *
     * @param class-string<object> $className
     *
     * @return (ResolvableMutableInputInterface&InputObjectType)|null
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface|null;

    /**
     * Returns the input or output type with this GraphQL name, or null when this mapper has none.
     *
     * @return (NamedType&Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType|MutableInterfaceType))|null
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapNameToType(string $typeName): (Type&NamedType)|null;
}
