<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Person::class)]
class OpenByParentClass
{
    #[Field]
    public function phone(Person $person): string
    {
        return 'open';
    }
}
