<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Animal
{
    #[Field]
    public string $sound = 'open';

    #[Field]
    public string $coat = 'open';

    #[Field]
    public function getTail(): string
    {
        return 'open';
    }

    #[Field]
    public function getPaws(): string
    {
        return 'open';
    }
}
