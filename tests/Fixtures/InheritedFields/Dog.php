<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Dog extends Animal implements Owned
{
    #[Field]
    public function getBreed(): string
    {
        return 'beagle';
    }

    #[Field(description: 'The breed or the kennel name')]
    public function getName(): string
    {
        return 'dog';
    }

    public function getOwner(): string
    {
        return 'Kate';
    }
}
