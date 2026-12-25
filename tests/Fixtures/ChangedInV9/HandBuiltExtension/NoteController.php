<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltExtension;

use TheCodingMachine\GraphQLite\Annotations\Query;

class NoteController
{
    #[Query(outputType: 'Note')]
    public function note(): Note
    {
        return new Note();
    }
}
