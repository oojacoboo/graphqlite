<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;

#[SourceField(name: 'test')]
#[SourceField(name: 'testBool', attributes: [new Logged()])]
#[SourceField(name: 'testRight', attributes: [new Right(name: 'FOOBAR')])]
abstract class AbstractFooType
{
    #[Field]
    public function customField(TestObject $test, string $param = 'foo'): string
    {
        return $test->getTest() . $param;
    }
}
