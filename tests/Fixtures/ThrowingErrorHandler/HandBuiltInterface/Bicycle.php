<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuiltInterface;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Bicycle implements Vehicle
{
    #[Field]
    public function getName(): string
    {
        return 'Tandem';
    }
}
