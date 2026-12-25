<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Implementations;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Novel implements Readable, Listenable
{
    #[Field]
    public function getPages(): int
    {
        return 300;
    }

    #[Field]
    public function getMinutes(): int
    {
        return 600;
    }
}
