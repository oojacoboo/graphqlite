<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\PorpaginasExtension;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

use function strlen;

/** A hand-built type without a class may still be extended by its name. */
#[ExtendType(name: 'Note')]
class NoteExtension
{
    #[Field]
    public function length(Note $note): int
    {
        return strlen($note->text);
    }
}
