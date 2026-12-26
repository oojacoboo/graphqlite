<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\SourceField;

/**
 * Its type is on a type class, unlike those of the classes above and below
 *
 * The type class does not read these attributes; the types of the classes below do.
 */
#[SourceField(name: 'paws', sourceName: 'paddedPaws', annotations: [new Logged()])]
class Dog extends Animal
{
    #[Field]
    #[Logged]
    public function getTail(): string
    {
        return 'wagging';
    }

    public function getPaddedPaws(): string
    {
        return 'padded';
    }
}
