<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Refused;

use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Annotations\Query;

class ResultController
{
    #[Query]
    public function items(): Result
    {
    }
}
