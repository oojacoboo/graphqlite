<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use DateTime;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithReturnDateTime
{
    #[Query]
    public function test(): DateTime
    {
        return new DateTime();
    }
}
