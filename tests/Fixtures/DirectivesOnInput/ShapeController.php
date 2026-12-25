<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesOnInput;

use TheCodingMachine\GraphQLite\Annotations\Query;

final class ShapeController
{
    #[Query]
    public function sides(ShapeInput $shape): int
    {
        return $shape->sides;
    }
}
