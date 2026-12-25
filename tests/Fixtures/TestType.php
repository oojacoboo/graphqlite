<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestObject::class)]
#[SourceField(name: 'test')]
#[SourceField(name: 'testBool', attributes: [new Logged()])]
#[SourceField(name: 'testRight', attributes: [new Right('FOOBAR')])]
#[SourceField(name: 'sibling', description: 'Test SourceField description')]
class TestType
{
    #[Field]
    public function customField(TestObject $test, string $param = 'foo'): string
    {
        return $test->getTest() . $param;
    }
}
