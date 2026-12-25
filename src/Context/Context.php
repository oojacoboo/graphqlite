<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Context;

/**
 * A GraphQL context for operations that have nothing to put in one; any other object does as well
 */
class Context
{
    /** Kept so that a subclass can call its parent constructor. */
    public function __construct()
    {
    }
}
