<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\QueryField;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

use function array_keys;
use function array_map;
use function array_reduce;
use function array_values;

/**
 * A simple implementation of the TypeMapperInterface that expects mapping to be passed in a setter.
 */
final class StaticTypeMapper implements TypeMapperInterface
{
    /** @var array<class-string,MutableObjectType|MutableInterfaceType> */
    private readonly array $types;

    /** @var array<string,Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType|MutableInterfaceType)> */
    private readonly array $notMappedTypes;

    /**
     * @param array<class-string,ObjectType|InterfaceType> $types An array mapping a fully qualified class name to the matching TypeInterface
     * @param array<string,ResolvableMutableInputInterface &InputObjectType> $inputTypes An array mapping a fully qualified class name to the matching InputTypeInterface
     * @param array<int,Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType|MutableInterfaceType)> $notMappedTypes An array containing ObjectType or ResolvableMutableInputInterface instances that are not mapped by default to any class.
     *                              ObjectType not linked to any type by default will have to be accessed using the outputType attribute of the annotations.
     */
    public function __construct(
        array $types = [],
        private readonly array $inputTypes = [],
        array $notMappedTypes = [],
    )
    {
        $this->types = array_map(fn (ObjectType|InterfaceType $type) => $this->castOutputTypeToMutable($type), $types);
        foreach ($this->types as $className => $type) {
            $type->setMappedClassName($className);
        }
        $this->notMappedTypes = array_reduce($notMappedTypes, function ($result, Type $type) {
            if ($type instanceof ObjectType || $type instanceof InterfaceType) {
                $type = $this->castOutputTypeToMutable($type);
            }

            $result[$type->name] = $type;

            return $result;
        }, []);
    }

    /** Copies a hand-built type to one that takes the fields of #[ExtendType] */
    private function castOutputTypeToMutable(ObjectType|InterfaceType $type): MutableObjectType|MutableInterfaceType
    {
        if ($type instanceof MutableObjectType || $type instanceof MutableInterfaceType) {
            return $type;
        }

        // The methods and public properties, because a subclass or a later assignment can change what the config says
        $config = [
            'name' => $type->name,
            'description' => $type->description,
            'fields' => $type->getFields(...),
            'interfaces' => $type->getInterfaces(...),
        ];

        if ($type instanceof InterfaceType) {
            return new MutableInterfaceType([
                'astNode' => $type->astNode,
                'extensionASTNodes' => $type->extensionASTNodes,
            ] + $config + $type->config);
        }

        $argsMapper = $type->argsMapper;

        return new MutableObjectType([
            'isTypeOf' => $type->isTypeOf(...),
            'resolveField' => $type->resolveFieldFn,
            // A field of #[ExtendType] resolves its arguments itself
            'argsMapper' => $argsMapper === null ? null : static fn (array $args, FieldDefinition $field, mixed ...$rest): mixed => $field instanceof QueryField
                ? $args
                : $argsMapper($args, $field, ...$rest),
            'astNode' => $type->astNode,
            'extensionASTNodes' => $type->extensionASTNodes,
        ] + $config + $type->config);
    }

    /** @return array<int,class-string<object>> */
    public function getSupportedClasses(): array
    {
        return array_keys($this->types);
    }

    /**
     * @param class-string<object> $className
     *
     * @return MutableObjectType|MutableInterfaceType|null
     */
    public function mapClassToType(string $className): MutableInterface|null
    {
        return $this->types[$className] ?? null;
    }

    /**
     * @param class-string<object> $className
     *
     * @return (ResolvableMutableInputInterface&InputObjectType)|null
     */
    public function mapClassToInputType(string $className): ResolvableMutableInputInterface|null
    {
        return $this->inputTypes[$className] ?? null;
    }

    /** @return (NamedType&Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType|MutableInterfaceType))|null */
    public function mapNameToType(string $typeName): (Type&NamedType)|null
    {
        if (isset($this->notMappedTypes[$typeName])) {
            return $this->notMappedTypes[$typeName];
        }

        foreach ([...array_values($this->types), ...array_values($this->inputTypes)] as $type) {
            if ($type->name === $typeName) {
                return $type;
            }
        }

        return null;
    }
}
