<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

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
