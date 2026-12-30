<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeNames\Types;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Type;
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
