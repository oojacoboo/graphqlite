<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAcross;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[ExtendType(class: Dog::class)]
class DogExtension
{
    #[Field]
    #[Logged]
    public function getCoat(Dog $dog): string
    {
        return 'guarded ' . $dog->coat;
    }
}
