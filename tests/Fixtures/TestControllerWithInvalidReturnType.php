<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use Exception;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithInvalidReturnType
{
    #[Query]
    public function test(): Exception
    {
        return new Exception('foo');
    }
}
