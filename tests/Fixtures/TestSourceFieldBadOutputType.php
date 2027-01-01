<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestObject::class)]
#[SourceField(name: 'test', outputType: '[NotExists]')]
class TestSourceFieldBadOutputType
{
}
