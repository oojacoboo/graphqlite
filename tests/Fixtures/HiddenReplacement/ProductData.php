<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class ProductData
{
    #[Field]
    public string $name = 'none';

    #[Field]
    public string $stock = 'none';

    public string $price = 'none';

    #[Field]
    public function setPrice(string $price = 'none'): void
    {
        $this->price = $price;
    }
}
