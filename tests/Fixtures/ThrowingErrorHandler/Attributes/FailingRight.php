<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\Right;

#[Attribute(Attribute::TARGET_METHOD)]
final class FailingRight extends Right
{
    public function __construct(string $name)
    {
        Failure::raise('Right');

        parent::__construct(name: $name);
    }
}
