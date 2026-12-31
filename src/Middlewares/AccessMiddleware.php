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
        if (! $this->accessCheck->guards($field)) {
            return $this->directiveApplier->processField($field);
        }

        $failWith = $field->getAttributes()->get(FailWith::class);
        $type = $field->getType();
        if ($type instanceof NonNull && self::mayAnswerWithNull($field, $failWith)) {
            $type = $type->getWrappedType();
            assert($type instanceof OutputType);
            $field = $field->withType($type);
        }

        $findCallerRefusal = $this->accessCheck->forCaller($field);
        $findSecurityRefusal = $this->accessCheck->forArguments($field);
        $refuse = fn (Logged|Right|Security $refusal): mixed => match (true) {
            $refusal instanceof Security && $refusal->isFailWithSet() => $refusal->getFailWith(),
            $failWith !== null => $failWith->getValue(),
            default => throw $this->accessCheck->toException($refusal),
        };

        $field = $this->directiveApplier->processField(
            $field->withResolver(self::guardAdmittedCaller($findSecurityRefusal, $refuse, $field->getResolver())),
        );

        if ($field === null) {
            return null;
        }

        return $field->withResolver(new AccessResolver($findCallerRefusal, $refuse, $field->getResolver()));
    }

    /** An input field has no fallback */
    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null
    {
        if (! $this->accessCheck->guards($field)) {
            return $this->directiveApplier->processInputField($field);
        }

        $findCallerRefusal = $this->accessCheck->forCaller($field);
        $findSecurityRefusal = $this->accessCheck->forArguments($field);
        $refuse = fn (Logged|Right|Security $refusal): never => throw $this->accessCheck->toException($refusal);

        $field = $this->directiveApplier->processInputField(
            $field->withResolver(self::guardAdmittedCaller($findSecurityRefusal, $refuse, $field->getResolver())),
        );

        if ($field === null) {
            return null;
        }

        return $field->withResolver(new AccessResolver($findCallerRefusal, $refuse, $field->getResolver()));
    }

    /**
     * The resolver behind #[Security], the one check left for a caller that #[Logged] and #[Right] let through
     *
     * @param Closure(object|null, array<int|string, mixed>): (Security|null) $findRefusal
     * @param Closure(Security): mixed $refuse
     */
    private static function guardAdmittedCaller(Closure $findRefusal, Closure $refuse, callable $resolver): Closure
    {
        return static function (object|null $source, mixed ...$arguments) use ($findRefusal, $refuse, $resolver): mixed {
            $refusal = $findRefusal($source, $arguments);

            return $refusal === null ? $resolver($source, ...$arguments) : $refuse($refusal);
        };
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
