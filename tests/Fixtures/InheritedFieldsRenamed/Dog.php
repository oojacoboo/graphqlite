<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsRenamed;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Dog extends Living
{
    #[Field(name: 'sound')]
    #[Logged]
    public function bark(): string
    {
        return 'guarded';
    }
}
