<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InterfaceAsOutputType\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(name: 'Product')]
interface ProductInterface
{
    #[Field]
    public function getName(): string;
}
