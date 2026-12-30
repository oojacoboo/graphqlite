<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

class Dog extends Animal
{
    public function getName(): string
    {
        return 'open';
    }

    public function getBreed(): string
    {
        return 'open';
    }
}
