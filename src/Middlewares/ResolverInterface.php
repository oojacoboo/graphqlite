<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

/**
 * Resolves a field's value on a type.
 *
 * @internal
 */
interface ResolverInterface
{
    public function toString(): string;

    /** The object the field belongs to: the source, or the controller for a query, mutation or subscription */
    public function executionSource(object|null $source): object|null;

    public function __invoke(object|null $source, mixed ...$args): mixed;
}
