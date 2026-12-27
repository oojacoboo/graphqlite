<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate;

use TheCodingMachine\GraphQLite\Attributes\Query;

class StatusController
{
    #[Query]
    public function billingStatus(): Billing\Status
    {
        return Billing\Status::Open;
    }

    #[Query]
    public function leaseStatus(): Lease\Status
    {
        return Lease\Status::Active;
    }
}
