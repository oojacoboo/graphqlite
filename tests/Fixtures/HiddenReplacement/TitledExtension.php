<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Replaces a field of an interface. */
#[ExtendType(class: Titled::class)]
class TitledExtension
{
    #[Field]
    #[StaffOnly]
    public function getSubtitle(Titled $titled): string
    {
        return 'for staff';
    }
}
