<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
final class ShelfInput
{
    public function __construct(
        #[Field]
        public readonly Publisher $publisher,
    ) {
    }
}
