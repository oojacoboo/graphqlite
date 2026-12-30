<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(name: 'PersonSummary')]
class PhoneExtension
{
    #[Field]
    public function phone(Person $person): string
    {
        return '555';
    }
}
