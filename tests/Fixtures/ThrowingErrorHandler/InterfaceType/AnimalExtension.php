<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\InterfaceType;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

#[ExtendType(class: Animal::class, description: 'A pet')]
class AnimalExtension
{
    #[Field]
    public function legs(Animal $animal): int
    {
        return 4;
    }
}
