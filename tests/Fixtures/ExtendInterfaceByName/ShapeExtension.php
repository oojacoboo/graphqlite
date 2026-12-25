<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendInterfaceByName;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\SourceField;

use function strtoupper;

#[ExtendType(name: 'Shape')]
#[SourceField(name: 'area')]
class ShapeExtension
{
    #[Field]
    public function title(Shape $shape): string
    {
        return strtoupper($shape->name());
    }
}
