<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Containers;

use Psr\Container\ContainerInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

/**
 * An always empty container (to use as a stub for the BasicAutoWiringContainer).
 *
 * @deprecated Use any PSR-11 container. Removed in GraphQLite 9.
 */
class EmptyContainer implements ContainerInterface
{
    public function __construct()
    {
        Deprecation::removed(self::class, 'Use any PSR-11 container.');
    }

    /**
     * @param string $id
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint
     */
    public function get($id): void
    {
        throw NotFoundException::notFound($id);
    }

    /**
     * @param string $id
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint
     */
    public function has($id): bool
    {
        return false;
    }
}
