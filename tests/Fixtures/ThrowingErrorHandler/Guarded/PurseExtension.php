<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Guarded;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Security;

/** Guards a field of the type in a form that raises a notice. */
#[ExtendType(class: Purse::class)]
class PurseExtension
{
    #[Field]
    #[Security(['expression' => 'is_logged()'])]
    public function cash(Purse $purse): string
    {
        return 'guarded';
    }
}
