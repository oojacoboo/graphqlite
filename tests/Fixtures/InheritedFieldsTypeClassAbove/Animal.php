<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAbove;

use TheCodingMachine\GraphQLite\Attributes\Field;

class Animal
{
    #[Field]
    public string $sound = 'open';
}
