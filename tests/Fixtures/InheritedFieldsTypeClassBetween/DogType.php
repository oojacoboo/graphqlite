<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Type;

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
