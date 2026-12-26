<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

#[ExtendType(class: Animal::class)]
class AnimalExtension
{
    #[Field]
    #[Logged]
    public function getSound(Animal $animal): string
    {
        return 'guarded ' . $animal->sound;
    }
}
