<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;

class PlainController
{
    #[Query]
    public function title(): string
    {
        return 'title';
    }
}
