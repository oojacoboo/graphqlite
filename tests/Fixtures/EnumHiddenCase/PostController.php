<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenCase;

use TheCodingMachine\GraphQLite\Attributes\Query;

final class PostController
{
    #[Query]
    public function post(): Post
    {
        return new Post(Moderation::Visible, Origin::Author);
    }

    #[Query]
    public function mutedPost(): Post
    {
        return new Post(Moderation::Muted, Origin::Author);
    }

    #[Query]
    public function importedPost(): Post
    {
        return new Post(Moderation::Visible, Origin::Import);
    }

    #[Query]
    public function countPosts(Moderation|null $moderation = null, Origin|null $origin = null): int
    {
        return 1;
    }
}
