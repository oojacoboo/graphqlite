<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\Security;

#[Attribute(Attribute::TARGET_METHOD)]
final class FailingSecurity extends Security
{
    public function __construct(string $expression)
    {
        Failure::raise('Security');

        parent::__construct(expression: $expression);
    }
}
