<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Containers;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

/** @deprecated Catch {@see NotFoundExceptionInterface}. Removed in GraphQLite 9. */
class NotFoundException extends RuntimeException implements NotFoundExceptionInterface
{
    public static function notFound(string $id): NotFoundException
    {
        return new self('Could not find entry with ID / type with class "' . $id . '"');
    }

    public static function notFoundInContainer(string $id): NotFoundException
    {
        return new self('GraphQL type "' . $id . '" could not be instantiated automatically. It has a constructor with compulsory parameters. Please create an entry in your container whose name is "' . $id . '"');
    }
}
