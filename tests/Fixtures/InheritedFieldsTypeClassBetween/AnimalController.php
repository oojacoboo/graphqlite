<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassBetween;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
    #[Query]
    public function animal(): Animal
    {
        return new Animal();
    }

    #[Query]
    public function dog(): Dog
    {
        return new Dog();
    }

    #[Query]
    public function puppy(): Puppy
    {
        return new Puppy();
    }

    #[Query]
    public function newborn(): Newborn
    {
        return new Newborn();
    }
}
