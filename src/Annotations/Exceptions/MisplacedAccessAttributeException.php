<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations\Exceptions;

use LogicException;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

use function sprintf;
use function str_replace;
use function strrpos;
use function substr;

/** An access attribute where it would do nothing, or that is no longer supported, so the field would be left unprotected. */
class MisplacedAccessAttributeException extends LogicException
{
    /** @param class-string<object> $attributeName */
    public static function onClass(string $attributeName, string $className): self
    {
        return new self(sprintf(
            '#[%s] on class %s does not protect its fields. Put it on each method or property it is meant for.',
            substr($attributeName, (int) strrpos('\\' . $attributeName, '\\')),
            // The name of an anonymous class holds a NUL byte before the path of its file
            str_replace("\0", ' in ', $className),
        ));
    }

    public static function hideIfUnauthorized(QueryFieldDescriptor|InputFieldDescriptor $descriptor): self
    {
        return new self(sprintf(
            'Field "%s" (%s) has #[HideIfUnauthorized], which no longer exists. Remove it, and #[Logged], #[Right] or #[Security] '
            . 'refuses the request instead; or leave the field out with a field middleware that returns null.',
            $descriptor->getName(),
            $descriptor->getOriginalResolver()->toString(),
        ));
    }
}
