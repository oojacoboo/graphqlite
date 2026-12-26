<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Puppy extends Dog
{
    #[Field]
    public int $age = 1;

    #[Field]
    public function getTag(): string
    {
        return 'own';
    }

    public function getMate(): Newborn
    {
        return new Newborn();
    }
}
