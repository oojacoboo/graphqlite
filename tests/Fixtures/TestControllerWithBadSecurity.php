<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Security;

class TestControllerWithBadSecurity
{
    #[Query]
    #[Security('this is not valid expression language')]
    public function testBadSecurity(): TestObject
    {
        return new TestObject('foo');
    }
}
