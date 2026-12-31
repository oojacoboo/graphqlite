<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use GraphQL\Error\Error;
use GraphQL\Utils\Utils;
use Throwable;

/**
 * TypeNotFoundException thrown when RecursiveTypeMapper fails to find a type.
 *
 * While CannotMapTypeException is more about error with configuration this exception can occur when request
 * contains a type which is unknown to the server.
 * Should not be handled by the user, webonyx/graphql-php will transform this under 'errors' key in the response.
 */
class TypeNotFoundException extends Error
{
    private Throwable|null $mistake = null;

    public static function createError(string $typeName): Error
    {
        return static::createLocatedError('Unknown type ' . Utils::printSafe($typeName));
    }

    /** @param Throwable $mistake What keeps the application from having a type with this name */
    public static function createForMistake(string $typeName, Throwable $mistake): self
    {
        $exception = new self('Unknown type ' . Utils::printSafe($typeName));
        $exception->mistake = $mistake;

        return $exception;
    }

    /**
     * Returns the mistake in the application behind this exception, to throw when its own code named the type
     *
     * It is not the previous exception, because a client may have chosen the name and must not read about it.
     *
     * @internal
     */
    public function getMistake(): Throwable|null
    {
        return $this->mistake;
    }
}
