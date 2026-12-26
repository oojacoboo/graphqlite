<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\ObjectType;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;

use function class_implements;
use function get_parent_class;
use function is_a;

/**
 * An object type built from the Type annotation
 *
 * @deprecated Check for a {@see MutableObjectType} whose getMappedClassName() is not null. Removed in GraphQLite 9.
 *
 * @phpstan-import-type ObjectConfig from ObjectType
 */
class TypeAnnotatedObjectType extends MutableObjectType
{
    /**
     * The class the type's own fields are read from: the PHP class it maps, or its type class
     *
     * @internal
     *
     * @var class-string<object>
     */
    private string $fieldsClassName;

    /**
     * @param class-string<object> $className
     * @param ObjectConfig $config
     */
    public function __construct(string $className, array $config)
    {
        parent::__construct($config, $className);

        $this->fieldsClassName = $className;
    }

    /** @param class-string<object> $className */
    public static function createFromAnnotatedClass(string $typeName, string $className, object|null $annotatedObject, FieldsBuilder $fieldsBuilder, RecursiveTypeMapperInterface $recursiveTypeMapper, bool $doNotMapInterfaces): self
    {
        $type = new self($className, [
            'name' => $typeName,
            'fields' => static function () use ($annotatedObject, $recursiveTypeMapper, $className, $fieldsBuilder, $typeName) {
                $parentType = self::findParentType($className, $recursiveTypeMapper);

                if ($annotatedObject !== null) {
                    $fields = $fieldsBuilder->getFields($annotatedObject, $typeName);
                } else {
                    $fields = $fieldsBuilder->getSelfFields($className, $typeName);
                }
                if ($parentType !== null) {
                    $parentFields = $parentType->getFields();
                    $finalFields = $parentFields;
                    foreach ($fields as $name => $field) {
                        $parentField = $parentFields[$field->name] ?? null;
                        $originClassName = $parentField !== null ? $fieldsBuilder->findOtherOriginClass($field, $parentField) : null;
                        if ($parentField !== null && $originClassName !== null && self::isSettledAbove($parentType, $parentField, $originClassName, $fieldsBuilder, $recursiveTypeMapper)) {
                            continue;
                        }

                        $finalFields[$name] = $field;
                    }

                    $fields = $finalFields;
                }

                // FIXME: we must get interfaces in THE CORRECT ORDER!!!!
                // FIXME: write tests for the order!!! => with 2 @ExtendType on the interface

                // FIXME: add an interface with a @Type that is implemented by noone.
                // Check that it does not trigger an exception.

                $interfaces = class_implements($className);
                foreach ($interfaces as $interface) {
                    if (! $recursiveTypeMapper->canMapClassToType($interface)) {
                        continue;
                    }

                    $interfaceType = $recursiveTypeMapper->mapClassToType($interface, null);

                    $interfaceFields = $interfaceType->getFields();
                    foreach ($interfaceFields as $name => $field) {
                        if (isset($fields[$name])) {
                            continue;
                        }

                        $fields[$name] = $field;
                    }
                }

                return $fields;
            },
            'interfaces' => static function () use ($className, $recursiveTypeMapper, $doNotMapInterfaces) {
                if ($doNotMapInterfaces === true) {
                    return [];
                }

                return $recursiveTypeMapper->findInterfaces($className);
            },
        ]);
        if ($annotatedObject !== null) {
            $type->fieldsClassName = $annotatedObject::class;
        }

        return $type;
    }

    /** @param class-string<object> $className */
    private static function findParentType(string $className, RecursiveTypeMapperInterface $recursiveTypeMapper): MutableObjectType|null
    {
        $parentClass = get_parent_class($className);

        return $parentClass !== false && $recursiveTypeMapper->canMapClassToType($parentClass)
            ? $recursiveTypeMapper->mapClassToType($parentClass, null)
            : null;
    }

    /**
     * Whether the types above a type already chose the field they serve over a definition read from a class
     *
     * They did when that class is the class of the topmost type of the line to serve that field's definition or is
     * above it, or when the type class of one of the types above is that class or extends it. A definition nearer
     * than that stays with the type that read it.
     *
     * @param FieldDefinition $parentField The field the parent type serves.
     * @param class-string $originClassName The class the other definition of the field was read from.
     */
    private static function isSettledAbove(MutableObjectType $parentType, FieldDefinition $parentField, string $originClassName, FieldsBuilder $fieldsBuilder, RecursiveTypeMapperInterface $recursiveTypeMapper): bool
    {
        // A type class can read the definition again below a type that replaced it, so the whole line is walked
        $definingType = $parentType;
        for ($type = self::findTypeAbove($parentType, $recursiveTypeMapper); $type !== null; $type = self::findTypeAbove($type, $recursiveTypeMapper)) {
            $fieldAbove = $type->findField($parentField->name);
            if ($fieldAbove === null || ! $fieldsBuilder->isSameDefinition($fieldAbove, $parentField)) {
                continue;
            }

            $definingType = $type;
        }

        $definingClassName = $definingType->getMappedClassName();
        if ($definingClassName !== null && is_a($definingClassName, $originClassName, true)) {
            return true;
        }

        for ($type = $parentType; $type instanceof self; $type = self::findTypeAbove($type, $recursiveTypeMapper)) {
            if ($type->fieldsClassName !== $type->getMappedClassName() && is_a($type->fieldsClassName, $originClassName, true)) {
                return true;
            }
        }

        return false;
    }

    private static function findTypeAbove(MutableObjectType $type, RecursiveTypeMapperInterface $recursiveTypeMapper): MutableObjectType|null
    {
        $className = $type->getMappedClassName();

        return $className !== null ? self::findParentType($className, $recursiveTypeMapper) : null;
    }
}
