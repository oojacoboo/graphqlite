<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
