<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields;

use TheCodingMachine\GraphQLite\Attributes\Query;

class RenamedController
{
    #[Query]
    #[RenameTo('renamed')]
    public function declared(): string
    {
        return 'renamed';
    }
}
