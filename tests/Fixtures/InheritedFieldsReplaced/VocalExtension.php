<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
