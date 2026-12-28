<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Described;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Shop::class, description: 'Sells things')]
class AddressExtension
{
    #[Field]
    public function street(Shop $shop): string
    {
        return 'Main Street';
    }
}
