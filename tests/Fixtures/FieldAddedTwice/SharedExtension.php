<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\SourceField;

/** The fields that several extensions of the contact inherit. */
#[SourceField(name: 'taxId', attributes: [new Logged()])]
abstract class SharedExtension
{
    #[Field]
    #[Logged]
    public function history(Person $person): string
    {
        return 'guarded';
    }
}
