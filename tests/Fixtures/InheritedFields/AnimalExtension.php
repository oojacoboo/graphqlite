<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

/** Replaces a field of a class that has no type. */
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
