<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

#[ExtendType(class: Dog::class)]
class DogExtension
{
    #[Field]
    #[Logged]
    public function getSound(Dog $dog): string
    {
        return 'guarded open';
    }

    #[Field]
    #[Logged]
    public function getName(Dog $dog): string
    {
        return 'guarded ' . $dog->getName();
    }
}
