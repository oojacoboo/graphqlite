<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtension;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

#[ExtendType(name: 'ContactSummary')]
class ContactSummaryExtension
{
    #[Field]
    public function phone(Contact $contact): string
    {
        return '555';
    }
}
