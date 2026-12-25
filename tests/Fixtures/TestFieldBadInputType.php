<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

#[Type(class: TestObject::class)]
class TestFieldBadInputType
{
    #[Field]
    public function testInput(TestObject $obj, #[UseInputType(inputType: '[NotExists]')]
    $input,): string
    {
        return 'foo';
    }
}
