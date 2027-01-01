<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\NoteFieldDirective;

/** Has a directive for fields, so mapping it is refused. */
#[Type]
#[NoteFieldDirective('colour')]
enum Colour
{
    #[EnumValue]
    case Red;
}
