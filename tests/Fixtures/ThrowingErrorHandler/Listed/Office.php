<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Listed;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\FailingType;

/** Not in the namespace of its schema, but listed by a type mapper of its own */
#[FailingType('Office')]
class Office
{
    #[Field]
    public function getCity(): string
    {
        return 'Oslo';
    }
}
