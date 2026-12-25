<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: TestObject::class)]
class TestTypeWithSetPrefix
{
    #[Field]
    public function settings(): string
    {
        return 'settings';
    }

    #[Field(name: 'numberOfParameters')]
    public function setOfParameters(): int
    {
        return 4;
    }
}
