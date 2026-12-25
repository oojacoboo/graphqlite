<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\OutputType;
use TheCodingMachine\GraphQLite\Annotations\FailWith;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Security\AccessCheck;

use function assert;

/**
 * Answers a refused caller with the fallback of the field, or an exception when it has none
 *
 * @internal
 */
final class AccessFieldMiddleware implements FieldMiddlewareInterface
{
    public function __construct(private readonly AccessCheck $accessCheck)
    {
    }

    public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): FieldDefinition|null
    {
        $findRefusal = $this->accessCheck->forField($queryFieldDescriptor);
        if ($findRefusal === null) {
            return $fieldHandler->handle($queryFieldDescriptor);
        }

        $failWith = $queryFieldDescriptor->getAttributes()->get(FailWith::class);
        $type = $queryFieldDescriptor->getType();
        if ($type instanceof NonNull && self::mayAnswerWithNull($queryFieldDescriptor, $failWith)) {
            $type = $type->getWrappedType();
            assert($type instanceof OutputType);
            $queryFieldDescriptor = $queryFieldDescriptor->withType($type);
        }

        $resolver = $queryFieldDescriptor->getResolver();

        return $fieldHandler->handle($queryFieldDescriptor->withResolver(
            function (object|null $source, mixed ...$arguments) use ($findRefusal, $failWith, $resolver): mixed {
                $refusal = $findRefusal($source, $arguments);

                return match (true) {
                    $refusal === null => $resolver($source, ...$arguments),
                    $refusal instanceof Security && $refusal->isFailWithSet() => $refusal->getFailWith(),
                    $failWith !== null => $failWith->getValue(),
                    default => throw $this->accessCheck->toException($refusal),
                };
            },
        ));
    }

    private static function mayAnswerWithNull(QueryFieldDescriptor $descriptor, FailWith|null $failWith): bool
    {
        if ($failWith !== null && $failWith->getValue() === null) {
            return true;
        }

        foreach ($descriptor->getAttributes()->all(Security::class) as $security) {
            if ($security->isFailWithSet() && $security->getFailWith() === null) {
                return true;
            }
        }

        return false;
    }
}
