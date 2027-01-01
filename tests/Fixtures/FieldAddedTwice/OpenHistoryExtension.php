<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Declares an inherited field again, without its guard. */
#[ExtendType(class: Contact::class)]
class OpenHistoryExtension extends SharedExtension
{
    #[Field]
    public function history(Person $person): string
    {
        return 'open';
    }
}
