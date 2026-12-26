<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[ExtendType(class: Dog::class)]
class DogExtension
{
    #[Field]
    #[Logged]
    public function getPrice(Dog $dog): string
    {
        return 'guarded ' . $dog->getPrice();
    }

    #[Field]
    #[Logged]
    public function getTeeth(Dog $dog): string
    {
        return 'guarded ' . $dog->teeth;
    }
}
