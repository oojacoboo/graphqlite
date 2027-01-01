<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Types;

use GraphQL\Error\SerializationError;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Types\EnumType;
use TheCodingMachine\GraphQLite\Types\ExposedEnumCase;

enum Availability
{
    case InStock;
    case SoldOut;
}

final class EnumTypeTest extends TestCase
{
    /** A directive is given the type after it is built, and may change the list. */
    public function testSerializesTheValuesThatADirectiveLeaves(): void
    {
        $type = new EnumType([new ExposedEnumCase(Availability::InStock, null, null), new ExposedEnumCase(Availability::SoldOut, null, null)], 'Availability', null);
        $type->config['values'] = ['AVAILABLE' => ['value' => Availability::InStock]];

        $this->assertSame('AVAILABLE', $type->serialize(Availability::InStock));
        $this->assertTrue($type->exposes(Availability::InStock));
        $this->assertFalse($type->exposes(Availability::SoldOut));
        $this->expectException(SerializationError::class);
        $type->serialize(Availability::SoldOut);
    }

    /** A directive may ask which cases are in the schema while it renames them. */
    public function testSerializesTheNameGivenAfterTheTypeWasAskedForACase(): void
    {
        $type = new EnumType([new ExposedEnumCase(Availability::InStock, null, null)], 'Availability', null);
        $this->assertTrue($type->exposes(Availability::InStock));

        $type->getValues()[0]->name = 'AVAILABLE';

        $this->assertSame('AVAILABLE', $type->serialize(Availability::InStock));
    }
}
