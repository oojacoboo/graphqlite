<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;

class ColourByNameController
{
    #[Query(outputType: 'Colour')]
    public function named(): mixed
    {
        return null;
    }
}
