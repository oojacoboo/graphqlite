<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\InterfaceType;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Animal::class, description: 'A pet')]
class AnimalExtension
{
    #[Field]
    public function legs(Animal $animal): int
    {
        return 4;
    }
}
