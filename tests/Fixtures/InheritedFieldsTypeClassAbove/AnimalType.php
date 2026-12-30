<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAbove;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(class: Animal::class)]
class AnimalType
{
    #[Field]
    #[Logged]
    public function getSound(Animal $animal): string
    {
        return 'guarded ' . $animal->sound;
    }
}
