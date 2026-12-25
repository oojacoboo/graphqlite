<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Closure;
use Throwable;

/**
 * The objects that one call of a prefetch method receives, and what came of that call
 *
 * @internal
 */
final class PrefetchBatch
{
    /** @var list<object>|null Null from the call on: an object that refers to its GraphQL context would keep it alive */
    private array|null $sources = [];

    private mixed $result = null;

    private Throwable|null $failure = null;

    public function isOpen(): bool
    {
        return $this->sources !== null;
    }

    public function add(object $source): void
    {
        $this->sources[] = $source;
    }

    /**
     * Calls the prefetch method once; later calls return the same result or throw the same exception
     *
     * @param Closure(list<object> $sources): mixed $prefetch
     */
    public function resolve(Closure $prefetch): mixed
    {
        if ($this->sources !== null) {
            $sources = $this->sources;
            $this->sources = null;
            // For a field that asks before the method returned: a method that waits on a deferred value resolves the others too
            $this->failure = new GraphQLRuntimeException('A prefetch method ran the queue of deferred values, so a field asked for its result before it returned.');

            try {
                $this->result = $prefetch($sources);
                $this->failure = null;
            } catch (Throwable $e) {
                $this->failure = $e;
            }
        }

        if ($this->failure !== null) {
            throw $this->failure;
        }

        return $this->result;
    }
}
