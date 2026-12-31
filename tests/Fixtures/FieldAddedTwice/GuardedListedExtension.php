<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[ExtendType(name: 'Contact')]
class GuardedListedExtension extends ListedExtension
{
    /** @return list<object> */
    protected function getGuards(): array
    {
        return [new Logged()];
    }
}
