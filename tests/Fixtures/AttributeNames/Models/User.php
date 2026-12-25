<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeNames\Models;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(name: 'Reader', description: 'Someone who borrows books.')]
class User
{
    #[Field(name: 'name', outputType: 'String!')]
    public function getLogin(): string
    {
        return 'reader';
    }
}
