<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\Types;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassA;

#[Type(class: ClassA::class)]
#[SourceField(name: 'foo')]
class ClassAType
{
}
