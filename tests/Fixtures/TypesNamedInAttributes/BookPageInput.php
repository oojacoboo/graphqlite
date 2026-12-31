<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

/** Has the prefix of a generated type in its name and cannot be instantiated, so mapping it is refused. */
#[Input(name: 'PorpaginasResult_Book')]
abstract class BookPageInput
{
    #[Field]
    public int $count;
}
