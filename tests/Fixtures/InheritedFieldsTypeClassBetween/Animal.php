<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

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
