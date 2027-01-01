<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(class: Poster::class)]
class PosterExtension
{
    #[Field]
    #[PublishedAs('stock')]
    public function getRoughStock(Poster $poster): string
    {
        return 'renamed';
    }

    #[Field]
    #[StaffOnly]
    public function getStock(Poster $poster): string
    {
        return 'for staff';
    }
}
