<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;

#[ExtendType(class: Contact::class)]
class OpenListedExtension extends ListedExtension
{
    /** @return list<object> */
    protected function getGuards(): array
    {
        return [];
    }
}
