<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\Hidden;

use TheCodingMachine\GraphQLite\Attributes\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[SourceField(name: 'secret', attributes: [new Logged(), new HideIfUnauthorized()])]
class SourceFieldType
{
    public function getSecret(): string
    {
        return 'secret';
    }
}
