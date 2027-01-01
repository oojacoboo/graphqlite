<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionDuplicate;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(name: 'DuplicateBook', description: 'First description from #[Type].')]
class Book
{
    #[Field]
    public function title(): string
    {
        return 'Title';
    }
}
