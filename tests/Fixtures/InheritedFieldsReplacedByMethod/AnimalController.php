<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplacedByMethod;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
    #[Query]
    public function animal(): Animal
    {
        return new Animal();
    }

    #[Query]
    public function dog(bool $puppy = false): Dog
    {
        return $puppy ? new Puppy() : new Dog();
    }

    #[Query]
    public function puppy(): Puppy
    {
        return new Puppy();
    }
}
