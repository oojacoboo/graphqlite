<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestTypeWithMagicProperty::class)]
#[MagicField(name: 'foo', phpType: 'string')]
class TestTypeWithMagicPropertyType
{
}
