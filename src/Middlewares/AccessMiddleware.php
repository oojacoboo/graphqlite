<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use Closure;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\OutputType;
use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Directives\DirectiveApplier;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Security\AccessCheck;

use function assert;

/**
 * Answers a refused caller with an exception, or with the fallback of the field when it has one
 *
 * #[Logged] and #[Right] go outside what the directives of the field wrap its resolver with, and #[Security], which
 * reads the arguments, inside. That is why this middleware runs the directives itself.
 *
 * @internal
 */
final class AccessMiddleware implements FieldMiddlewareInterface, InputFieldMiddlewareInterface
{
    public function __construct(
        private readonly AccessCheck $accessCheck,
        private readonly DirectiveApplier $directiveApplier,
    ) {
    }

    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
    {
        $attributes = $field->getAttributes();
        $logged = $attributes->get(Logged::class);
        $rights = $attributes->all(Right::class);
        $securities = $attributes->all(Security::class);
        if ($logged === null && $rights === [] && $securities === []) {
            return $this->directiveApplier->processField($field);
        }

        $failWith = $attributes->get(FailWith::class);
        $type = $field->getType();
        if ($type instanceof NonNull && self::mayAnswerWithNull($failWith, $securities)) {
            $type = $type->getWrappedType();
            assert($type instanceof OutputType);
            $field = $field->withType($type);
        }

        $resolver = $field->getResolver();
        if ($securities === []) {
            $resolver = self::toClosure($resolver);
        } else {
            $findRefusal = $this->accessCheck->forArguments($securities, $field);
            $resolver = function (object|null $source, mixed ...$arguments) use ($findRefusal, $failWith, $resolver): mixed {
                $refusal = $findRefusal($source, $arguments);

                return match (true) {
                    $refusal === null => $resolver($source, ...$arguments),
                    $refusal->isFailWithSet() => $refusal->getFailWith(),
                    $failWith !== null => $failWith->getValue(),
                    default => throw $this->accessCheck->toException($refusal),
                };
            };
        }

        $field = $this->directiveApplier->processField($field->withResolver($resolver));
        if ($field === null || ($logged === null && $rights === [])) {
            return $field;
        }

        return $field->withResolver(new AccessResolver($this->accessCheck, $logged, $rights, $failWith, $field->getResolver()));
    }

    /** An input field has no fallback */
    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null
    {
        $attributes = $field->getAttributes();
        $logged = $attributes->get(Logged::class);
        $rights = $attributes->all(Right::class);
        $securities = $attributes->all(Security::class);
        if ($logged === null && $rights === [] && $securities === []) {
            return $this->directiveApplier->processInputField($field);
        }

        $resolver = $field->getResolver();
        if ($securities === []) {
            $resolver = self::toClosure($resolver);
        } else {
            $findRefusal = $this->accessCheck->forArguments($securities, $field);
            $resolver = function (object|null $source, mixed ...$arguments) use ($findRefusal, $resolver): mixed {
                $refusal = $findRefusal($source, $arguments);

                return $refusal === null
                    ? $resolver($source, ...$arguments)
                    : throw $this->accessCheck->toException($refusal);
            };
        }

        $field = $this->directiveApplier->processInputField($field->withResolver($resolver));
        if ($field === null || ($logged === null && $rights === [])) {
            return $field;
        }

        return $field->withResolver(new AccessResolver($this->accessCheck, $logged, $rights, null, $field->getResolver()));
    }

    /**
     * The resolver of a field without #[Security], as a closure, so that the error for a missing argument does not name its PHP method
     *
     * A resolver that a middleware has set may have scalar parameters, which are checked strictly when this file makes
     * the call. That of a directive, or of a middleware after this one, may be in a file without strict_types.
     */
    private static function toClosure(callable $resolver): Closure
    {
        return $resolver instanceof ResolverInterface
            ? $resolver(...)
            : static fn (object|null $source, mixed ...$arguments): mixed => $resolver($source, ...$arguments);
    }

    /** @param list<Security> $securities */
    private static function mayAnswerWithNull(FailWith|null $failWith, array $securities): bool
    {
        if ($failWith !== null && $failWith->getValue() === null) {
            return true;
        }

        foreach ($securities as $security) {
            if ($security->isFailWithSet() && $security->getFailWith() === null) {
                return true;
            }
        }

        return false;
    }
}
