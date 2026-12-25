<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesOnInterface;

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
