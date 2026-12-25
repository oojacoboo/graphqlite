<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use RuntimeException;

use function class_alias;

class MissingAttributeException extends RuntimeException
{
    public static function missingTypeExceptionToUseSourceField(): self
    {
        return new self('You cannot use the #[SourceField] attribute without also adding a #[Type] or #[ExtendType] attribute.');
    }

    public static function missingTypeException(string $className): self
    {
        return new self('GraphQL type class "' . $className . '" must provide a #[Type] attribute.');
    }

    public static function missingExtendTypeException(): self
    {
        return new self('Expected an #[ExtendType] attribute.');
    }
}

class_alias(MissingAttributeException::class, 'TheCodingMachine\GraphQLite\MissingAnnotationException');
