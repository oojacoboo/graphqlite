<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Context;

/**
 * Contexts implementing this interface can be reseted.
 *
 * @deprecated Any object can be the context. Removed in GraphQLite 9.
 */
interface ResetableContextInterface
{
    public function reset(): void;
}
