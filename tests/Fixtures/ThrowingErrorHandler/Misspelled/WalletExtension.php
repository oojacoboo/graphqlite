<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Misspelled;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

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
