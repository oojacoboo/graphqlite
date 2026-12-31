<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

/** An existing product, as the client names it */
final class ProductReference
{
    public function __construct(public readonly int $id, public int $discount = 0)
    {
    }
}
