<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Attributes;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;

#[ExtendType(class: 'foo')]
class ClassWithInvalidExtendType
{
}
