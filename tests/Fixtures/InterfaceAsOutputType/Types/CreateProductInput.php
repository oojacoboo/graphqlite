<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InterfaceAsOutputType\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class CreateProductInput
{
    public function __construct(
        #[Field]
        public string $name,
    ) {
    }
}
