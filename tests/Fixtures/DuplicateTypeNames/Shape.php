<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** GraphQLite generates an object type named "ShapeImpl" for it, because no class with a type implements it. */
#[Type]
interface Shape
{
    #[Field]
    public function name(): string;
}
