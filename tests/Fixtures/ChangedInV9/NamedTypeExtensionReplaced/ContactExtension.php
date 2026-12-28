<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtensionReplaced;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Contact::class)]
class ContactExtension
{
    #[Field]
    public function phone(Contact $contact): string
    {
        return '555';
    }
}
