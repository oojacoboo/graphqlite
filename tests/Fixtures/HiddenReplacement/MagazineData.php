<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class MagazineData extends BookData
{
    #[Field]
    public function setPrice(string $price = 'none'): void
    {
        $this->price = 'own ' . $price;
    }
}
