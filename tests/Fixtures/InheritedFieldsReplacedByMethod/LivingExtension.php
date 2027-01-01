<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplacedByMethod;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

#[ExtendType(class: Living::class)]
class LivingExtension
{
    #[Field]
    #[Logged]
    public function getHabitat(Living $living): string
    {
        return 'guarded ' . $living->habitat;
    }
}
