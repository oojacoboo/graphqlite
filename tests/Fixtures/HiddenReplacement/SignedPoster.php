<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class SignedPoster extends Poster
{
    #[Field]
    #[PublishedAs('price')]
    public function getAuctionPrice(): string
    {
        return 'renamed below';
    }

    #[Field]
    #[StaffOnly]
    public function getPrice(): string
    {
        return 'for staff';
    }
}
