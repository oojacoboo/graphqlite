<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use DateTime;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithUnionInputParam
{
    /**
     * @param TestObject|TestObject2 $testObject
     * @return string
     */
    #[Query]
    public function test($testObject): string
    {
        return 'foo';
    }
}
