<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtensionReplaced;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

#[ExtendType(class: Contact::class)]
class ContactExtension
{
    #[Field]
    public function phone(Contact $contact): string
    {
        return '555';
    }
}
