<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderTypeMapper\Controllers;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderTypeMapper\Types\TestLegacyObject;

class TestLegacyController
{
    #[Query]
    public function getLegacyObject(): TestLegacyObject
    {
        return new TestLegacyObject();
    }
}
