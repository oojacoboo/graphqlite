<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(name: 'Reader', description: 'Someone who borrows books.')]
class User
{
    #[Field(name: 'name', outputType: 'String!')]
    public function getLogin(): string
    {
        return 'reader';
    }
}
