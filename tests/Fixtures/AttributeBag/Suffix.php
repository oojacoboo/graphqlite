<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

use Attribute;

/** Adds to what a field answers; implements no library interface. */
#[Attribute]
class Suffix
{
    public function __construct(public readonly string $suffix)
    {
    }
}
