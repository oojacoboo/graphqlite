<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuilt;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Security;

/** Guards a field of the type in a form that raises a notice. */
#[ExtendType(class: Lamp::class)]
class LampExtension
{
    #[Field]
    #[Security(['expression' => 'is_logged()'])]
    public function code(Lamp $lamp): string
    {
        return 'guarded';
    }
}
