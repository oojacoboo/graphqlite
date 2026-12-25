<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendInterfaceByName;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
final class Square implements Shape
{
    public function name(): string
    {
        return 'square';
    }

    public function area(): float
    {
        return 4.0;
    }
}
