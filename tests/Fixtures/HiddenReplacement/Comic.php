<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Type;

/** Inherits what the class in between replaced. */
#[Type]
class Comic extends Book
{
}
