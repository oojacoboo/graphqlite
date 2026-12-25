<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Decorated;

final class Order
{
    /** @param list<string> $lines */
    public function __construct(public array $lines)
    {
    }
}
