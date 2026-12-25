<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use Attribute;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Attribute(Attribute::TARGET_CLASS)]
final class FailingType extends Type
{
    public function __construct(string $name)
    {
        Failure::raise('Type');

        parent::__construct(name: $name);
    }
}
