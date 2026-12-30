<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\InterfaceDirective;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\OneOf;

#[Type]
#[Marked]
#[OneOf]
interface Shape
{
    #[Field]
    public function area(): int;
}
