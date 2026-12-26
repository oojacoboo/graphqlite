<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltBetween;

use TheCodingMachine\GraphQLite\Attributes\Type;

/** Reads the field of the type class above the type built by hand again. */
#[Type(class: Puppy::class)]
class PuppyType extends AnimalType
{
}
