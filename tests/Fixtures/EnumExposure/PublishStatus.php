<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumExposure;

use TheCodingMachine\GraphQLite\Attributes\EnumValue;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Only the cases with #[EnumValue] reach the schema; the internal ones stay hidden. */
#[Type]
enum PublishStatus: string
{
    #[EnumValue(description: 'Visible to everyone.')]
    case Published = 'published';

    /** Goes live later. */
    #[EnumValue]
    case Scheduled = 'scheduled';

    // Internal-only working state, deliberately left unannotated so it never enters the schema.
    case Draft = 'draft';

    // Internal-only terminal state, likewise hidden.
    case Archived = 'archived';
}
