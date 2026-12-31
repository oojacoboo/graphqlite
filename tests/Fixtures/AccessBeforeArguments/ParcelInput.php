<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives\Kept;

/** A guarded field whose value a directive keeps */
#[Input]
final class ParcelInput
{
    public function __construct(
        #[Field]
        #[Logged]
        #[Kept]
        public readonly ProductReference $product,
    ) {
    }
}
