<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestObject::class)]
class TestTypeWithDescriptions
{
    /** @param string $arg1 Test argument description */
    #[Field]
    public function customField(TestObject $test, string $arg1): string
    {
        return $test->getTest() . $arg1;
    }
}
