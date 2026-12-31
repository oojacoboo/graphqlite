<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use Closure;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;

/**
 * The #[Logged] and #[Right] checks of a field, around its resolver and what its directives wrap it with
 *
 * A field asks {@see findRefusal()} before it builds the arguments, and calls {@see getResolver()} for a caller that
 * neither refuses. Anything that calls this object as a resolver gets the same check, but has built the arguments.
 *
 * @internal
 */
final class AccessResolver
{
    /** @var callable */
    private $resolver;

    /**
     * @param Closure(): (Logged|Right|null) $findRefusal
     * @param Closure(Logged|Right): mixed $refuse Returns the fallback of the field, or throws when it has none
     */
    public function __construct(
        private readonly Closure $findRefusal,
        private readonly Closure $refuse,
        callable $resolver,
    ) {
        $this->resolver = $resolver;
    }

    /** The attribute that refuses the caller */
    public function findRefusal(): Logged|Right|null
    {
        return ($this->findRefusal)();
    }

    /** The fallback of the field, or an exception when it has none */
    public function refuse(Logged|Right $refusal): mixed
    {
        return ($this->refuse)($refusal);
    }

    /** The resolver without the check */
    public function getResolver(): callable
    {
        return $this->resolver;
    }

    public function __invoke(object|null $source, mixed ...$arguments): mixed
    {
        $refusal = $this->findRefusal();

        return $refusal === null ? ($this->resolver)($source, ...$arguments) : $this->refuse($refusal);
    }
}
