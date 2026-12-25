<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

/**
 * Maps a PHP class to a GraphQL type.
 *
 * Unlike the TypeMapperInterface, if a given class does not map a type, parent classes are explored.
 *
 * @unstable See https://graphqlite.thecodingmachine.io/docs/semver.html
 */
interface RecursiveTypeMapperInterface
{
    /**
     * Returns the class itself or its closest parent with an output type, or null.
     *
     * @return class-string<object>|null
     */
    public function findClosestMatchingParent(string $className): string|null;

    /**
     * Returns the output type of the class or of its closest mapped parent; a PHP interface has an interface type.
     *
     * @param class-string<object> $className
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToType(string $className): MutableObjectType|MutableInterfaceType;

    /**
     * Returns the object type to resolve a value of this class to.
     *
     * @param class-string<object> $className
     * @param MutableInterfaceType|null $interface The type the field declares, when that is an interface
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToObjectType(string $className, MutableInterfaceType|null $interface = null): MutableObjectType;

    /**
     * Returns the type of a field that returns this class: an interface when another mapped class extends it.
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInterfaceOrType(string $className): OutputType&Type;

    /**
     * Returns the interfaces that the object type of the class implements.
     *
     * @return InterfaceType[] Not only MutableInterfaceType, because the interface generated for a class is none
     */
    public function findInterfaces(string $className): array;

    /**
     * Returns the input type of the class. Parent classes are not looked at.
     *
     * @return InputObjectType&ResolvableMutableInputInterface
     *
     * @throws CannotMapTypeExceptionInterface
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface;

    /**
     * Returns the input or output type with this GraphQL name.
     *
     * @return NamedType&Type&(InputType|OutputType)
     *
     * @throws TypeNotFoundException
     */
    public function mapNameToType(string $typeName): Type&NamedType;

    /** Whether a type mapper has an object or interface type with this name. The type is not finished to find out. */
    public function isExtendable(string $typeName): bool;

    /**
     * Returns the type of every class with an output type, by class, so that introspection can list them. A class that
     * has an input type as well comes with that one.
     *
     * @return array<string, Type&NamedType>
     */
    public function getOutputTypes(): array;
}
