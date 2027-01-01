<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** Also replaces a field of the type itself. */
#[ExtendType(class: Contact::class)]
class GuardedByClass
{
    #[Field]
    #[Logged]
    public function phone(Contact $contact): string
    {
        return 'guarded';
    }

    #[Field]
    #[Logged]
    public function email(Contact $contact): string
    {
        return 'guarded';
    }
}
