<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments;

use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLException;

use function sprintf;

final class Page
{
    /** Refuses every number, with a message for the client */
    #[Factory]
    public static function create(int $number): self
    {
        throw new GraphQLException(sprintf('There is no page %d', $number));
    }
}
