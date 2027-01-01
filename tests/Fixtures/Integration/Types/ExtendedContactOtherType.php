<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Contact;

#[ExtendType(name: 'ContactOther')]
#[SourceField(name: 'name', phpType: 'string')]
class ExtendedContactOtherType
{
    #[Field]
    public function phone(Contact $contact): string
    {
        return '0123456789';
    }
}
