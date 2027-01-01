<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[MagicField(name: 'foo', outputType: 'String!', description: 'Test MagicField description')]
class TestTypeWithMagicProperty
{
    public function __get(string $var)
    {
        return 'foo';
    }
}
