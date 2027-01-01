<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives\Traced;

/** A guarded field whose resolver a directive wraps */
#[Input]
final class GiftInput
{
    #[Field]
    #[Logged]
    #[Traced]
    public ProductReference $product;
}
