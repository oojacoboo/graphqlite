<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\InterfaceDirective;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ShapeController
{
    #[Query]
    public function shape(): Shape
    {
        return new Square();
    }
}
