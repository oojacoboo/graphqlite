<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[SourceField(name: 'margin')]
class Product
{
    #[Field]
    public string $name = 'open';

    #[Field]
    public string $price = 'open';

    #[Field]
    public string $stock = 'open';

    #[Field]
    public function getCost(): string
    {
        return 'open';
    }

    public function getMargin(): string
    {
        return 'open';
    }
}
