<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionDuplicate;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/**
 * Deliberate conflict: the base #[Type] already provided a description, so the extension
 * providing another one MUST trigger DuplicateDescriptionOnTypeException at schema build time.
 */
#[ExtendType(class: Book::class, description: 'Second description from #[ExtendType].')]
class BookExtension
{
    #[Field]
    public function extraField(Book $book): string
    {
        return 'extra';
    }
}
