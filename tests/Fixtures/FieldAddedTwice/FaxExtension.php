<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Contact::class)]
class FaxExtension extends SharedExtension
{
    #[Field]
    public function fax(Contact $contact): string
    {
        return 'fax';
    }
}
