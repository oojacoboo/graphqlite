<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderCustomTypeMapper\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
final class TestCustomMapperObject
{
    #[Field]
    public function getFoo(): int
    {
        return 42;
    }
}
