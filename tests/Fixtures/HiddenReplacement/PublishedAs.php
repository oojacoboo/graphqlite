<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use Attribute;

/** Gives its field another name. */
#[Attribute(Attribute::TARGET_METHOD)]
final class PublishedAs
{
    public function __construct(public readonly string $name)
    {
    }
}
