<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class Puppy extends Dog
{
    #[Field]
    public int $weeks;
}
