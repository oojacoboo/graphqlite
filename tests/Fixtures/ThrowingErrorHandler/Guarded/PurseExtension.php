<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Guarded;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\FailingSecurity;

/** Guards a field of the type with an attribute that fails once. */
#[ExtendType(class: Purse::class)]
class PurseExtension
{
    #[Field]
    #[FailingSecurity('is_logged()')]
    public function cash(Purse $purse): string
    {
        return 'guarded';
    }
}
