<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\WithArray;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models\Item;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models\Playlist;

class PlaylistController
{
    /** @return Playlist|Item[] */
    #[Query]
    public function playlist(): Playlist
    {
        return new Playlist();
    }
}
