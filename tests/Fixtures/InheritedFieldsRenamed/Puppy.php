<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsRenamed;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Puppy extends Dog
{
}
