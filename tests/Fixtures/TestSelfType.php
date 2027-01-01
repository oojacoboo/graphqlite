<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[SourceField(name: 'test')]
class TestSelfType
{
    private $foo = 'foo';

    public function test(): string
    {
        return $this->foo;
    }
}
