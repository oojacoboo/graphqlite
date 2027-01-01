<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Exceptions;

use LogicException;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Mappers\TypeExtenderInterface;

use function sprintf;
use function str_replace;

/** A method that GraphQLite 8 called and GraphQLite 9 does not, so that what it guards would be open. */
class UncalledMethodException extends LogicException
{
    /** @param string $replacement The method to write in its place */
    public static function forRootFields(ReflectionMethod $method, string $replacement): self
    {
        return self::create($method, 'What it adds, changes or removes would be ignored. Implement ' . $replacement . ' instead.');
    }

    public static function forTypeMapper(ReflectionMethod $method): self
    {
        return self::create($method, 'What it adds to a type would be ignored. Implement ' . TypeExtenderInterface::class . ' in the type mapper.');
    }

    private static function create(ReflectionMethod $method, string $advice): self
    {
        return new self(sprintf(
            '%s::%s() is not called in GraphQLite 9. %s',
            // The name of an anonymous class holds a NUL byte before the path of its file
            str_replace("\0", ' in ', $method->getDeclaringClass()->getName()),
            $method->getName(),
            $advice,
        ));
    }
}
