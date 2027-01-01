<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** A guarded field that hydrates the constructor */
#[Input]
final class ReviewInput
{
    public function __construct(
        #[Field]
        #[Logged]
        public readonly ProductReference $product,
    ) {
    }
}
