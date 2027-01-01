<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

/**
 * A type whose class name does not END with Type
 */
#[Type(class: TestObject::class)]
#[SourceField(name: 'test')]
class TypeFoo
{
}
