<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Prefetch;

use TheCodingMachine\GraphQLite\Annotations\Query;

final class TrackController
{
    /** @param list<Track> $tracks */
    public function __construct(private readonly array $tracks)
    {
    }

    /** @return list<Track> */
    #[Query]
    public function tracks(): array
    {
        return $this->tracks;
    }
}
