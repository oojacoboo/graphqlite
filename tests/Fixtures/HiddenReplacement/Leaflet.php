<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Leaflet extends Printed
{
    #[Field(name: 'author')]
    #[StaffOnly]
    public function getWriter(): string
    {
        return 'for staff';
    }

    #[Field(name: 'variant')]
    #[StaffOnly]
    public function getStaffVariant(): string
    {
        return 'for staff';
    }

    /** The one of the two that this schema gets */
    #[Field]
    public function getVariant(): string
    {
        return 'open';
    }
}
