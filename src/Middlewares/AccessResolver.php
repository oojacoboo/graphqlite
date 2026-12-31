<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use Closure;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use Throwable;

/**
 * Checks the access attributes of a field before the resolver it wraps
 *
 * #[Logged] and #[Right] do not read the arguments, so a field asks for them with {@see findCallerRefusal()} before it
 * resolves its parameters. When a directive wraps this resolver, the field resolves its parameters first, because the
 * wrapper is called with them, and every check runs inside the wrapper. {@see answerArgumentError()} then keeps an
 * argument that cannot be built from answering a refused caller.
 *
 * @internal
 */
final class AccessResolver
{
    /** @var callable */
    private $resolver;

    /**
     * @param Closure(): (Logged|Right|null) $findCallerRefusal
     * @param Closure(object|null, array<int|string, mixed>, bool): (Logged|Right|Security|null) $findRefusal
     * @param Closure(Logged|Right|Security): mixed $refuse Returns the fallback of the field, or throws when it has none
     */
    public function __construct(
        private readonly Closure $findCallerRefusal,
        private readonly Closure $findRefusal,
        private readonly Closure $refuse,
        callable $resolver,
    ) {
        $this->resolver = $resolver;
    }

    /** The #[Logged] or #[Right] that refuses the caller */
    public function findCallerRefusal(): Logged|Right|null
    {
        return ($this->findCallerRefusal)();
    }

    /** The fallback of the field, or an exception when it has none */
    public function refuse(Logged|Right|Security $refusal): mixed
    {
        return ($this->refuse)($refusal);
    }

    /**
     * The refusal of a caller that #[Logged] or #[Right] refuses, for a wrapped field whose arguments could not be built
     *
     * The fallback of the field does not go through the wrapper, which cannot be called without the arguments.
     *
     * @throws Throwable the error itself, for a caller that neither refuses.
     */
    public function answerArgumentError(Throwable $error): mixed
    {
        $refusal = $this->findCallerRefusal();

        return $refusal === null ? throw $error : $this->refuse($refusal);
    }

    public function __invoke(object|null $source, mixed ...$arguments): mixed
    {
        return $this->resolve($source, $arguments, false);
    }

    /** Resolves the field for a caller that {@see findCallerRefusal()} does not refuse, so that only #[Security] is left to check */
    public function resolveForAdmittedCaller(object|null $source, mixed ...$arguments): mixed
    {
        return $this->resolve($source, $arguments, true);
    }

    /** @param array<int|string, mixed> $arguments */
    private function resolve(object|null $source, array $arguments, bool $isCallerAdmitted): mixed
    {
        $refusal = ($this->findRefusal)($source, $arguments, $isCallerAdmitted);

        return $refusal === null ? ($this->resolver)($source, ...$arguments) : $this->refuse($refusal);
    }
}
