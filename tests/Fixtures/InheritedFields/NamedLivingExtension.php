<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

#[ExtendType(name: 'Living')]
class NamedLivingExtension
{
    #[Field]
    #[Logged]
    public function getGenus(Living $living): string
    {
        return 'guarded ' . $living->genus;
    }
}
