<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\ClassTree;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AccountController
{
    #[Query]
    public function account(): Account
    {
        return new SavingsAccount();
    }
}
