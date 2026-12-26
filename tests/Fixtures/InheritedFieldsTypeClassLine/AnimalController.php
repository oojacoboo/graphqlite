<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassLine;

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
}
