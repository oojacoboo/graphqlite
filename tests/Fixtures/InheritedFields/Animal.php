<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Animal
{
    #[Field]
    public function getLegs(): int
    {
        return 4;
    }

    #[Field]
    public function getName(): string
    {
        return 'animal';
    }
}
