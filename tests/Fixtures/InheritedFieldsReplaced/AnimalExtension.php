<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
