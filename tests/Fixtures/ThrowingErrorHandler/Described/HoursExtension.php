<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Described;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\Failure;

/** Fails once while the type is extended. */
#[ExtendType(class: [new Failure('ExtendType'), Shop::class][1])]
class HoursExtension
{
    #[Field]
    public function opensAt(Shop $shop): int
    {
        return 9;
    }
}
