<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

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
