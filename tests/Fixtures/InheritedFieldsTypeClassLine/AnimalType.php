<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassLine;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Animal::class)]
class AnimalType
{
    #[Field]
    public function getSound(Animal $animal): string
    {
        return $animal->sound;
    }
}
