<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[ExtendType(name: 'Contact')]
class GuardedByName
{
    #[Field]
    #[Logged]
    public function phone(Contact $contact): string
    {
        return 'guarded';
    }
}
