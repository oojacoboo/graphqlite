<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesOnInput;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesOnInterface\Marked;

/** Misuse: `@marked` is an OBJECT directive */
#[Input]
#[Marked]
final class ShapeInput
{
    #[Field]
    public int $sides;
}
