<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class BookData extends ProductData
{
    #[Field]
    #[StaffOnly]
    public function setPrice(string $price = 'none'): void
    {
        $this->price = 'staff ' . $price;
    }

    #[Field]
    #[StaffOnly]
    public function setStock(string $stock = 'none'): void
    {
        $this->stock = 'staff ' . $stock;
    }
}
