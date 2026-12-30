<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFinalProperty;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
    #[Query]
    public function dog(Dog $dog): string
    {
        return $dog->noise . ', ' . $dog->sound;
    }

    #[Query]
    public function puppy(Puppy $puppy): string
    {
        return $puppy->noise . ', ' . $puppy->sound;
    }
}
