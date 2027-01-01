<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
