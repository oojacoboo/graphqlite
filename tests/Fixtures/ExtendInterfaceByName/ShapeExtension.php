<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendInterfaceByName;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\SourceField;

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
