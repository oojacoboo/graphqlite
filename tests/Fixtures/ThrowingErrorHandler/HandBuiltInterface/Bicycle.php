<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuiltInterface;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Bicycle implements Vehicle
{
    #[Field]
    public function getName(): string
    {
        return 'Tandem';
    }
}
