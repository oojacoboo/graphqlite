<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Person::class)]
class LetterExtension extends SharedExtension
{
    #[Field]
    public function letter(Person $person): string
    {
        return 'letter';
    }
}
