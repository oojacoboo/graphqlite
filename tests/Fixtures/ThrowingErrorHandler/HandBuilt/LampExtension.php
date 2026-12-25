<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuilt;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes\FailingSecurity;

/** Guards a field of the type with an attribute that fails once. */
#[ExtendType(class: Lamp::class)]
class LampExtension
{
    #[Field]
    #[FailingSecurity('is_logged()')]
    public function code(Lamp $lamp): string
    {
        return 'guarded';
    }
}
