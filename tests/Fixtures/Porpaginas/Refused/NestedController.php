<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Refused;

use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Attributes\Query;

class NestedController
{
    /** @return Result|string[][] */
    #[Query]
    public function rows(): Result
    {
    }
}
