<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

final class Author
{
    public function __construct(public readonly string $name)
    {
    }
}
