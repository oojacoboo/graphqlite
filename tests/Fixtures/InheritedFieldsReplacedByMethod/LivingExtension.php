<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplacedByMethod;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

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
