<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\SourceFieldMethod;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Ticket::class)]
#[SourceField(name: 'amount', sourceName: 'total')]
#[SourceField(name: 'fee')]
class TicketType
{
}
