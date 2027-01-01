<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use ArrayObject;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithIterableReturnType
{
    #[Query]
    public function test(): ArrayObject
    {
        return new ArrayObject();
    }
}
