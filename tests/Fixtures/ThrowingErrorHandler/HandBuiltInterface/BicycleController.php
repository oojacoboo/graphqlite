<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\HandBuiltInterface;

use TheCodingMachine\GraphQLite\Annotations\Query;

class BicycleController
{
    #[Query]
    public function bicycle(): Bicycle
    {
        return new Bicycle();
    }
}
