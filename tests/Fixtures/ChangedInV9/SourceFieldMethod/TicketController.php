<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\SourceFieldMethod;

use TheCodingMachine\GraphQLite\Annotations\Query;

class TicketController
{
    #[Query]
    public function ticket(): Ticket
    {
        return new Ticket();
    }
}
