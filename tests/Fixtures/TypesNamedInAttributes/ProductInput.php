<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\NoteFieldDirective;

/** Has a directive for fields, so mapping it is refused. */
#[Input]
#[NoteFieldDirective('product')]
class ProductInput
{
    #[Field]
    public string $name;
}
