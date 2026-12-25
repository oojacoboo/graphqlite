<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function gettype;

/**
 * An exception thrown when a resolver returns a value that is not compatible with the GraphQL type.
 */
class TypeMismatchRuntimeException extends GraphQLRuntimeException
{
    /** GraphQLite 9 requires `$expectedType`. */
    public static function unexpectedNullValue(Type|null $expectedType = null): self
    {
        if ($expectedType === null) {
            Deprecation::once(
                'TypeMismatchRuntimeException::unexpectedNullValue() without a type is deprecated and refused in GraphQLite 9. '
                . 'Pass the expected type.',
            );

            return new self('Unexpected null value for non nullable field.');
        }

        return new self('Unexpected null value for non nullable field. Expected: "' . $expectedType->toString() . '"');
    }

    public static function expectedIterable(mixed $result): self
    {
        return new self('Expected resolved value to be iterable but got "' . gettype($result) . '"');
    }

    public static function expectedObject(mixed $result): self
    {
        return new self('Expected resolved value to be an object but got "' . gettype($result) . '"');
    }

    public function addInfo(string $fieldName, string $location): void
    {
        $this->message = 'In ' . $location . ' (declaring field "' . $fieldName . '"): ' . $this->message;
    }
}
