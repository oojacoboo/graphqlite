<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltParent;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Animal
{
    #[Field]
    public string $sound = 'open';

    #[Field]
    public string $weight = 'open';
}
