<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MutationInterfaceFreeze\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
interface ResultInterface
{
    #[Field]
    public function getMessage(): string;
}
