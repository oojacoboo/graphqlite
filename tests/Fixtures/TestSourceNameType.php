<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestSourceName::class)]
#[MagicField(name: 'foo2', outputType: 'String!', sourceName: 'foo')]
#[SourceField(name: 'bar2', sourceName: 'bar')]
class TestSourceNameType
{
}
