<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Declares fields again that the class in between replaced. */
#[Type]
class Magazine extends Book
{
    #[Field]
    public string $price = 'own';

    #[Field]
    public function getCost(): string
    {
        return 'own';
    }
}
