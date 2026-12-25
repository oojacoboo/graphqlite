<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use ArrayObject;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithNullableArray
{
    /**
     * @param array<int|null> $params
     * @return array<int|null>
     */
    #[Query]
    public function test(array $params): array
    {
        return $params;
    }
}
