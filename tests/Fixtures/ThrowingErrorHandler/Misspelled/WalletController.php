<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Misspelled;

use TheCodingMachine\GraphQLite\Annotations\Query;

class WalletController
{
    #[Query]
    public function wallet(): Wallet
    {
        return new Wallet();
    }
}
