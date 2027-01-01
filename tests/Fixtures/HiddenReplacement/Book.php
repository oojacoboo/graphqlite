<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Replaces the fields of its parent class, of its interface and of its own members. */
#[Type]
#[SourceField(name: 'margin', attributes: [new StaffOnly()])]
#[SourceField(name: 'shelf', attributes: [new StaffOnly()])]
class Book extends Product implements Titled
{
    #[Field]
    public string $isbn = 'open';

    #[Field]
    public string $shelf = 'open';

    #[Field]
    #[StaffOnly]
    public function getCost(): string
    {
        return 'for staff';
    }

    #[Field]
    #[StaffOnly]
    public function getTitle(): string
    {
        return 'for staff';
    }

    public function getSubtitle(): string
    {
        return 'open';
    }
}
