<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Described;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Raises a notice while the type is extended. */
#[ExtendType(['class' => Shop::class])]
class HoursExtension
{
    #[Field]
    public function opensAt(Shop $shop): int
    {
        return 9;
    }
}
