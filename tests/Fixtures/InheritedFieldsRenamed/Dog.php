<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsRenamed;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Type;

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
