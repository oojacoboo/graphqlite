<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\InterfaceType;

use TheCodingMachine\GraphQLite\Annotations\Query;

class AnimalController
{
    #[Query]
    public function animal(): Animal
    {
        return new Dog();
    }
}
