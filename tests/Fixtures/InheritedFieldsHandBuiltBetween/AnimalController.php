<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltBetween;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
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
