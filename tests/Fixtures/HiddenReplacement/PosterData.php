<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class PosterData extends ProductData
{
    #[Field]
    #[PublishedAs('price')]
    public function setListPrice(string $listPrice = 'none'): void
    {
        $this->price = 'renamed';
    }

    #[Field]
    #[StaffOnly]
    public function setPrice(string $price = 'none'): void
    {
        $this->price = 'staff ' . $price;
    }
}
