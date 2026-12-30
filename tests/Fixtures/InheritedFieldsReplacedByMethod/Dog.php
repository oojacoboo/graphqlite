<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplacedByMethod;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Type;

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
