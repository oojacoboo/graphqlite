<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use Exception;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Prefetch;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Type;

/**
 */
#[Type(class: TestObject::class)]
class TestTypeWithInvalidPrefetchMethod
{
    /**
     */
    #[Field]
    public function test(object $source, #[Prefetch('notExists')] $data): string
    {
        return 'foo';
    }
}
