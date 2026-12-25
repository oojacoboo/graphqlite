<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\UntypedImplementation;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Only another interface with a type is below it. */
#[Type]
interface Aircraft
{
    #[Field]
    public function name(): string;
}
