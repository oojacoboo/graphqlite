<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

/** Cannot be instantiated, so mapping it is refused. */
#[Input]
abstract class OrderInput
{
    #[Field]
    public string $reference;
}
