<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Security\AccessCheck;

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
     * @param list<Right> $rights
     * @param FailWith|null $failWith The fallback of the field
     */
    public function __construct(
        private readonly AccessCheck $accessCheck,
        private readonly Logged|null $logged,
        private readonly array $rights,
        private readonly FailWith|null $failWith,
        callable $resolver,
    ) {
        $this->resolver = $resolver;
    }

    /** The attribute that refuses the caller */
    public function findRefusal(): Logged|Right|null
    {
        return $this->accessCheck->findCallerRefusal($this->logged, $this->rights);
    }

    /** The fallback of the field, or an exception when it has none */
    public function refuse(Logged|Right $refusal): mixed
    {
        if ($this->failWith === null) {
            throw $this->accessCheck->toException($refusal);
        }

        return $this->failWith->getValue();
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
