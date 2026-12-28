<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Listed;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Not in the namespace of its schema, but listed by a type mapper of its own */
#[Type(['name' => 'Office'])]
class Office
{
    #[Field]
    public function getCity(): string
    {
        return 'Oslo';
    }
}
