<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Prefetch;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestObject::class)]
class TestTypeWithPrefetchMethods
{
    #[Field]
    public function test(
        TestObject $testObject,
        #[Prefetch('prefetch1')]
        $prefetchedData1,
        #[Prefetch('prefetch2')]
        $prefetchedData2,
        int $arg3,
        #[Prefetch('prefetch3')]
        $prefetchedData3,
    ): string
    {
        return $prefetchedData1[0] . $arg3;
    }

    public static function prefetch1(iterable $testObjects, string $arg1)
    {
        return [$arg1];
    }

    public static function prefetch2(iterable $testObjects, string $arg2)
    {
        return [$arg2];
    }

    public static function prefetch3(iterable $testObjects, string $arg4)
    {
        return [$arg4];
    }
}
