<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(class: Puppy::class)]
class PuppyType extends DogType
{
    protected function label(): string
    {
        return 'a puppy';
    }
}
