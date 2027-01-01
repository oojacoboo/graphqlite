<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Invoice
{
    #[Field]
    public function getNumber(): string
    {
        return '1001';
    }
}
