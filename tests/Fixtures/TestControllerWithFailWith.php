<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithFailWith
{
    #[Query]
    #[Logged]
    #[FailWith(null)]
    public function testFailWith(): TestObject
    {
        return new TestObject('foo');
    }
}
