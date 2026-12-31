<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;

class SizeByNameController
{
    #[Query(outputType: 'Size')]
    public function named(): mixed
    {
        return null;
    }
}
