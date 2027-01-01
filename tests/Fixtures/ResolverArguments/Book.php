<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments;

final class Book
{
    public function __construct(public readonly string $title)
    {
    }
}
