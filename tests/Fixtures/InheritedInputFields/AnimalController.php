<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFields;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;

class AnimalController
{
    #[Query]
    public function dog(Dog $dog): string
    {
        return self::describe($dog);
    }

    #[Query]
    public function puppy(Puppy $puppy): string
    {
        return self::describe($puppy);
    }

    #[Query]
    public function puppyUpdate(
        #[UseInputType('PuppyUpdateInput!')]
        Puppy $puppy,
    ): string
    {
        return self::describe($puppy);
    }

    private static function describe(Animal $animal): string
    {
        return $animal->sound . ', ' . $animal->color . ', ' . $animal->teeth . ', ' . $animal->tag;
    }
}
