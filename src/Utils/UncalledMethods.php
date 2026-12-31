<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Utils;

use ReflectionMethod;
use TheCodingMachine\GraphQLite\Exceptions\UncalledMethodException;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\Mappers\TypeExtenderInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\QueryProviderInterface;

use function get_class_methods;
use function method_exists;

/**
 * Refuses a public method that GraphQLite 8 called and GraphQLite 9 does not
 *
 * @internal
 */
final class UncalledMethods
{
    /** @throws UncalledMethodException */
    public static function refuseInQueryProvider(QueryProviderInterface $queryProvider): void
    {
        self::refuseRootFieldMethods($queryProvider, new ReflectionMethod($queryProvider, 'getFields'), 'getFields(Operation $operation)');
    }

    /** @throws UncalledMethodException */
    public static function refuseInFieldsBuilder(FieldsBuilder $fieldsBuilder): void
    {
        self::refuseRootFieldMethods($fieldsBuilder, new ReflectionMethod($fieldsBuilder, 'getOperations'), 'getOperations(object $controller, Operation $operation)');
    }

    /** @throws UncalledMethodException */
    public static function refuseInTypeMapper(TypeMapperInterface $typeMapper): void
    {
        if ($typeMapper instanceof TypeExtenderInterface) {
            return;
        }

        foreach (get_class_methods(TypeExtenderInterface::class) as $name) {
            if (! method_exists($typeMapper, $name)) {
                continue;
            }

            $method = new ReflectionMethod($typeMapper, $name);
            if ($method->isPublic()) {
                throw UncalledMethodException::forTypeMapper($method);
            }
        }
    }

    /**
     * Refuses the three methods in a class that inherits $called
     *
     * One that is abstract in the class that declares $called is accepted, because $called may get its fields from it.
     *
     * @param ReflectionMethod $called The method that GraphQLite 9 calls for the root fields
     */
    private static function refuseRootFieldMethods(object $object, ReflectionMethod $called, string $replacement): void
    {
        $callingClass = $called->getDeclaringClass();
        foreach (['getQueries', 'getMutations', 'getSubscriptions'] as $name) {
            if (! method_exists($object, $name)) {
                continue;
            }

            $method = new ReflectionMethod($object, $name);
            $isBelow = $method->getDeclaringClass()->isSubclassOf($callingClass);
            $isImplementation = $callingClass->hasMethod($name) && $callingClass->getMethod($name)->isAbstract();
            if ($method->isPublic() && $isBelow && ! $isImplementation) {
                throw UncalledMethodException::forRootFields($method, $replacement);
            }
        }
    }
}
