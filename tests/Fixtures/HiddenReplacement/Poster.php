<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Gives the names of fields that only staff gets to other ones. */
#[Type]
class Poster extends Printed
{
    #[Field]
    public string $format = 'open';

    #[Field]
    #[PublishedAs('price')]
    public function getListPrice(): string
    {
        return 'renamed';
    }

    #[Field]
    #[StaffOnly]
    public function getPrice(): string
    {
        return 'for staff';
    }

    #[Field(name: 'author')]
    #[StaffOnly]
    public function getPainter(): string
    {
        return 'for staff';
    }

    #[Field]
    #[PublishedAs('author')]
    public function getPseudonym(): string
    {
        return 'renamed';
    }

    /** The other way around: the field for staff takes the name of an open one */
    #[Field]
    #[StaffOnly]
    #[PublishedAs('format')]
    public function getExactFormat(): string
    {
        return 'for staff';
    }
}
