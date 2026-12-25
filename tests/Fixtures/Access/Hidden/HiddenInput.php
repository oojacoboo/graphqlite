<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class HiddenInput
{
    #[Field]
    #[HideIfUnauthorized]
    public string $secret;
}
