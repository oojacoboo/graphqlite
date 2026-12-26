<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
