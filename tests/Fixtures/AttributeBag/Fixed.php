<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

use Attribute;

/** Gives a parameter its value and keeps it out of the schema; implements no library interface. */
#[Attribute(Attribute::TARGET_PARAMETER)]
class Fixed
{
    public function __construct(public readonly string $value)
    {
    }
}
