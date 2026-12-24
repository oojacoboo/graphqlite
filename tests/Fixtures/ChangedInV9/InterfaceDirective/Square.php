<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\InterfaceDirective;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
#[Marked]
final class Square implements Shape
{
    public function area(): int
    {
        return 4;
    }
}
