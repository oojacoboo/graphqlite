<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\OutputType;
use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Security\AccessCheck;

use function assert;

/**
 * Answers a refused caller with an exception, or with the fallback of the field when it has one
 *
 * @internal
 */
final class AccessMiddleware implements FieldMiddlewareInterface, InputFieldMiddlewareInterface
{
    public function __construct(private readonly AccessCheck $accessCheck)
    {
    }

    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        $findRefusal = $this->accessCheck->forField($field);
        if ($findRefusal === null) {
            return $field;
        }

        $failWith = $field->getAttributes()->get(FailWith::class);
        $type = $field->getType();
        if ($type instanceof NonNull && self::mayAnswerWithNull($field, $failWith)) {
            $type = $type->getWrappedType();
            assert($type instanceof OutputType);
            $field = $field->withType($type);
        }

        return $field->withResolver(new AccessResolver(
            $this->accessCheck->forCaller($field),
            $findRefusal,
            fn (Logged|Right|Security $refusal): mixed => match (true) {
                $refusal instanceof Security && $refusal->isFailWithSet() => $refusal->getFailWith(),
                $failWith !== null => $failWith->getValue(),
                default => throw $this->accessCheck->toException($refusal),
            },
            $field->getResolver(),
        ));
    }

    /** An input field has no fallback */
    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        $findRefusal = $this->accessCheck->forField($field);
        if ($findRefusal === null) {
            return $field;
        }

        return $field->withResolver(new AccessResolver(
            $this->accessCheck->forCaller($field),
            $findRefusal,
            fn (Logged|Right|Security $refusal): never => throw $this->accessCheck->toException($refusal),
            $field->getResolver(),
        ));
    }

    private static function mayAnswerWithNull(QueryFieldDescriptor $field, FailWith|null $failWith): bool
    {
        if ($failWith !== null && $failWith->getValue() === null) {
            return true;
        }

        foreach ($field->getAttributes()->all(Security::class) as $security) {
            if ($security->isFailWithSet() && $security->getFailWith() === null) {
                return true;
            }
        }

        return false;
    }
}
