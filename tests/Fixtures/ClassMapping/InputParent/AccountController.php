<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputParent;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AccountController
{
    #[Query]
    public function account(): OwnedAccount
    {
        return new OwnedAccount();
    }

    #[Query]
    public function rename(Account $account): string
    {
        return $account->name;
    }
}
