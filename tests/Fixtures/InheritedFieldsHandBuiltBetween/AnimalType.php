<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltBetween;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(class: Animal::class)]
class AnimalType
{
    #[Field]
    public function getSound(Animal $animal): string
    {
        return $animal->sound;
    }
}
