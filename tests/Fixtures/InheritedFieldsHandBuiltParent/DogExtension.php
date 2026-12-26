<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltParent;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[ExtendType(class: Dog::class)]
class DogExtension
{
    #[Field]
    #[Logged]
    public function getWeight(Dog $dog): string
    {
        return 'guarded ' . $dog->weight;
    }
}
