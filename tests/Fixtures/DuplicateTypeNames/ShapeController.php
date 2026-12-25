<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ShapeController
{
    #[Query]
    public function shape(): ShapeImpl
    {
        return new ShapeImpl();
    }

    #[Query]
    public function drawing(): Shape
    {
        return new class implements Shape {
            public function name(): string
            {
                return 'drawing';
            }
        };
    }
}
