<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Attributes\Field;

/** A class without a type. */
class Animal
{
    #[Field]
    public string $legs = 'open';
}
