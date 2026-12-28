<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtension;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Extends the default type by its name, which means the same in GraphQLite 9. */
#[ExtendType(name: 'Contact')]
class ContactExtension
{
    #[Field]
    public function email(Contact $contact): string
    {
        return 'kate@example.com';
    }
}
