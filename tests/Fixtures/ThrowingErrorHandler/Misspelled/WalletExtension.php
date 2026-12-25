<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Misspelled;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** Would guard a field if its name were right. */
#[ExtendType(name: 'Walet')]
class WalletExtension
{
    #[Field]
    #[Logged]
    public function cash(Wallet $wallet): string
    {
        return 'guarded';
    }
}
