<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;

#[ExtendType(class: Vocal::class)]
class VocalExtension
{
    #[Field]
    #[Logged]
    public function getCall(Vocal $vocal): string
    {
        return 'guarded ' . $vocal->getCall();
    }
}
