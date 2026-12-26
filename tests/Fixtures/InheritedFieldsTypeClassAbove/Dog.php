<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAbove;

use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Dog extends Animal
{
}
