<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

#[ExtendType(class: Puppy::class)]
class PuppyExtension
{
    #[Field]
    #[Logged]
    public function getBreed(Puppy $puppy): string
    {
        return 'guarded ' . $puppy->getBreed();
    }
}
