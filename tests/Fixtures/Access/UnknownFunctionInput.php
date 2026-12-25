<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Security;

#[Input]
class UnknownFunctionInput
{
    #[Field]
    #[Security('no_such_function(this)')]
    public string $value;
}
