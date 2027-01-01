<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;

class BooksByNameController
{
    #[Query(outputType: 'PorpaginasResult_BookInput')]
    public function named(): mixed
    {
        return null;
    }
}
