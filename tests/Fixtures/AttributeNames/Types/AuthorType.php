<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeNames\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeNames\Models\Author;

#[Type(class: Author::class)]
#[SourceField(name: 'name')]
#[MagicField(name: 'penName', phpType: 'string')]
class AuthorType
{
    #[Field]
    public function getInitial(Author $author): string
    {
        return $author->getName()[0];
    }
}
