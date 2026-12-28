<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtension;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(name: 'ContactSummary')]
class ContactSummaryExtension
{
    #[Field]
    public function phone(Contact $contact): string
    {
        return '555';
    }
}
