<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNames\Inquiry;

/** A plain PHP enum, outside the schema, with the short name of a type inside it. */
enum Department: string
{
    case Sales = 'sales';
    case Support = 'support';
}
