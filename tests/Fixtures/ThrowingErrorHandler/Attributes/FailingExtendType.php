<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;

#[Attribute(Attribute::TARGET_CLASS)]
final class FailingExtendType extends ExtendType
{
    /** @param class-string<object> $class */
    public function __construct(string $class)
    {
        Failure::raise('ExtendType');

        parent::__construct(class: $class);
    }
}
