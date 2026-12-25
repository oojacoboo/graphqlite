<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Security;

#[Input]
class UnknownFunctionInput
{
    #[Field]
    #[Security('no_such_function(this)')]
    public string $value;
}
