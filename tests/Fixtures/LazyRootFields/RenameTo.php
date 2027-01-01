<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class RenameTo
{
    public function __construct(public readonly string $name)
    {
    }
}
