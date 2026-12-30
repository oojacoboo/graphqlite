<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltParent;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Puppy extends Dog
{
}
