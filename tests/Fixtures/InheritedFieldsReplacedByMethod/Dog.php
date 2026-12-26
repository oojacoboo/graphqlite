<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplacedByMethod;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Dog extends Animal
{
    #[Field]
    #[Logged]
    public function getSound(): string
    {
        return 'guarded ' . $this->sound;
    }
}
