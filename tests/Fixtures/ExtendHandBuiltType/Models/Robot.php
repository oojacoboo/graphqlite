<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType\Models;

/** Mapped by a hand-built ObjectType that implements the interface type of Machine. */
final class Robot implements Machine
{
    public function __construct(public readonly string $name)
    {
    }
}
