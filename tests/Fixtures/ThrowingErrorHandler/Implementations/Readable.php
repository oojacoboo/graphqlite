<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Implementations;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
interface Readable
{
    #[Field]
    public function getPages(): int;
}
