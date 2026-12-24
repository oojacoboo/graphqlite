<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtensionReplaced;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(class: Contact::class, name: 'ContactSummary', default: false)]
class ContactSummaryType
{
    #[Field]
    public function initial(Contact $contact): string
    {
        return $contact->name[0];
    }

    #[Field]
    public function phone(Contact $contact): string
    {
        return '555';
    }
}
