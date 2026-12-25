<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\SharedContext;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Prefetch;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
final class Track
{
    #[Field]
    public string $title = 'Prelude';

    #[Field]
    public function plays(#[Prefetch('countTracks')] int $count): int
    {
        return $count;
    }

    #[Field]
    public function likes(#[Prefetch('countTracks')] int $count): int
    {
        return $count;
    }

    /** @param iterable<self> $tracks */
    public static function countTracks(iterable $tracks): int
    {
        return 1;
    }
}
