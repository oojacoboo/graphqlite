<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassLine;

use TheCodingMachine\GraphQLite\Annotations\Type;

/** Reads the field of the type class above again. */
#[Type(class: Dog::class)]
class DogType extends AnimalType
{
}
