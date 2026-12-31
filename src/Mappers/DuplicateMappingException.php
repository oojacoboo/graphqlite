<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;

use function is_int;
use function sprintf;

class DuplicateMappingException extends RuntimeException
{
    public static function createForType(string $sourceClass, string $type1, string $type2): self
    {
        throw new self(sprintf("The class '%s' should be mapped by only one GraphQL type class. Two classes are pointing via the #[Type] attribute to this class: '%s' and '%s'", $sourceClass, $type1, $type2));
    }

    /**
     * @param class-string<object> $sourceClass
     * @param class-string<object> $className1
     * @param class-string<object> $className2
     */
    public static function createForFactory(string $sourceClass, string $className1, string $method1, string $className2, string $method2): self
    {
        throw new self(sprintf("The class '%s' should be mapped to only one GraphQL Input type. Two methods are pointing via the #[Factory] attribute to this class: '%s::%s' and '%s::%s'", $sourceClass, $className1, $method1, $className2, $method2));
    }

    public static function createForTypeName(string $type, string $sourceClass1, string $sourceClass2): self
    {
        return new self(sprintf("The type '%s' is created by 2 different classes: '%s' and '%s'", $type, $sourceClass1, $sourceClass2));
    }

    /** @return static */
    public static function createForQuery(string $sourceClass, string $queryName, ReflectionMethod|ReflectionProperty $firstReflector, ReflectionMethod|ReflectionProperty $secondReflector): self
    {
        $firstName = sprintf('%s::%s', $firstReflector->getDeclaringClass()->getName(), $firstReflector->getName());
        if ($firstReflector instanceof ReflectionMethod) {
            $firstName .= '()';
        }

        $secondName = sprintf('%s::%s', $secondReflector->getDeclaringClass()->getName(), $secondReflector->getName());
        if ($secondReflector instanceof ReflectionMethod) {
            $secondName .= '()';
        }

        throw new self(sprintf("The query/mutation/field '%s' is declared twice in class '%s'. First in '%s', second in '%s'", $queryName, $sourceClass, $firstName, $secondName));
    }

    public static function createForQueryInTwoControllers(string $sourceClass1, string $sourceClass2, string $queryName): self
    {
        throw new self(sprintf("The query/mutation '%s' is declared twice: in class '%s' and in class '%s'", $queryName, $sourceClass1, $sourceClass2));
    }

    public static function createForQueryInOneMethod(string $queryName, ReflectionMethod $method): self
    {
        throw new self(sprintf("The query/mutation/field '%s' is declared twice in '%s::%s()'", $queryName, $method->getDeclaringClass()->getName(), $method->getName()));
    }

    public static function createForQueryInOneProperty(string $queryName, ReflectionProperty $property): self
    {
        throw new self(sprintf("The query/mutation/field '%s' is declared twice in '%s::%s'", $queryName, $property->getDeclaringClass()->getName(), $property->getName()));
    }

    /** @param class-string|int $extension1 A number for fields that were added without the name of a class */
    public static function createForExtendedField(string $typeName, string $fieldName, string|int $extension1, string|int $extension2): self
    {
        $describe = static fn (string|int $extension): string => is_int($extension) ? 'a call to addFields()' : "class '" . $extension . "'";

        return new self(sprintf("The field '%s' is added to the type '%s' twice: by %s and by %s. Declare it in one place, with the attributes that guard it.", $fieldName, $typeName, $describe($extension1), $describe($extension2)));
    }

    /** @return static */
    public static function createForDefaultInput(string $sourceClass): self
    {
        throw new self(sprintf("The class '%s' should be mapped to only one GraphQL Input type as default. Two default inputs are declared as default via the #[Input] attribute.", $sourceClass));
    }

    public static function createForTwoInputs(string $typeName, string $firstClass, string $secondClass): self
    {
        if ($firstClass === $secondClass) {
            throw new self(sprintf("The input type '%s' is created 2 times in '%s'", $typeName, $firstClass));
        }

        throw new self(sprintf("The input type '%s' is created by 2 different classes: '%s' and '%s'", $typeName, $firstClass, $secondClass));
    }
}
