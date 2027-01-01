<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Dog::class)]
class DogType
{
    #[Field]
    #[Logged]
    public function getCoat(Dog $dog): string
    {
        return 'guarded ' . $dog->coat;
    }
}
