<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNames;

use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;

/** A guard that was left under its name of GraphQLite 8 beside an attribute that was renamed. */
class SecretController
{
    #[Query]
    #[Logged]
    public function secret(): string
    {
        return 'secret';
    }
}
