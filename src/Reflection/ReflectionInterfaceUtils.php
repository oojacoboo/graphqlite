<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Reflection;

use ReflectionClass;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff_key;

/** @deprecated Copy the method if you need it. Removed in GraphQLite 9. */
class ReflectionInterfaceUtils
{
    /**
     * Returns a list of all interfaces directly implemented by this class/interface.
     * "Super" interfaces are not returned.
     *
     * @deprecated Copy the method if you need it. Removed in GraphQLite 9.
     *
     * @param ReflectionClass<T> $reflectionClass
     *
     * @return array<string,ReflectionClass<T>> Interfaces indexed by FQCN
     *
     * @template T of object
     */
    public static function getDirectlyImplementedInterfaces(ReflectionClass $reflectionClass): array
    {
        Deprecation::removed(
            'ReflectionInterfaceUtils::getDirectlyImplementedInterfaces()',
            'Copy the method if you need it.',
        );

        $interfaces = $reflectionClass->getInterfaces();

        $subInterfaces = [];
        foreach ($interfaces as $interface) {
            $subInterfaces += $interface->getInterfaces();
        }

        return array_diff_key($interfaces, $subInterfaces);
    }
}
