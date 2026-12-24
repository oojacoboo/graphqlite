<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Recommended;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models\Item;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\HandBuiltList\Models\Playlist;

/** The recommended forms. */
class PlaylistController
{
    #[Query]
    public function playlist(): Playlist
    {
        return new Playlist();
    }

    /** @return Playlist<Item> */
    #[Query]
    public function asGeneric(): Playlist
    {
        return new Playlist();
    }

    /** @return Item[] */
    #[Query(outputType: '[Item!]!')]
    public function asOutputType(): Playlist
    {
        return new Playlist();
    }
}
