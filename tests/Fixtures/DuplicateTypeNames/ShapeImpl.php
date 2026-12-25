<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypeNames;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Has nothing to do with Shape but the name of the type generated for it. */
#[Type]
class ShapeImpl
{
    #[Field]
    public function name(): string
    {
        return 'shape';
    }
}
