<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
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
    public function stray(): Stray
    {
        return new Stray();
    }

    #[Query]
    public function newborn(): Newborn
    {
        return new Newborn();
    }
}
