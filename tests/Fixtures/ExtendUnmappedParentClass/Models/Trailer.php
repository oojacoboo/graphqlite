<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendUnmappedParentClass\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

/** Maps to an input type only. */
#[Input]
class Trailer
{
    #[Field]
    public string $plate;
}
