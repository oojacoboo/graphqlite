<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Described;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\FailingExtendType;

/** Fails once while the type is extended. */
#[FailingExtendType(Shop::class)]
class HoursExtension
{
    #[Field]
    public function opensAt(Shop $shop): int
    {
        return 9;
    }
}
