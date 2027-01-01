<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendUnmappedParentClass\Types;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendUnmappedParentClass\Models\Trailer;

#[ExtendType(name: 'TrailerSummary')]
class TrailerSummaryExtension
{
    #[Field]
    public function axles(Trailer $trailer): int
    {
        return 2;
    }
}
