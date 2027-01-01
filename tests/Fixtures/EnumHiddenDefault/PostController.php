<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenDefault;

use TheCodingMachine\GraphQLite\Attributes\Query;

use function array_map;
use function implode;

final class PostController
{
    #[Query]
    public function exposed(Moderation $moderation = Moderation::Visible): string
    {
        return $moderation->name;
    }

    #[Query]
    public function single(Moderation $moderation = Moderation::Muted): string
    {
        return $moderation->name;
    }

    #[Query]
    public function nullable(Moderation|null $moderation = Moderation::Muted): string
    {
        return $moderation->name ?? 'none';
    }

    /** @param Moderation[] $moderations */
    #[Query]
    public function several(array $moderations = [Moderation::Visible, Moderation::Muted]): string
    {
        return implode(', ', array_map(static fn (Moderation $moderation): string => $moderation->name, $moderations));
    }

    /** @param Moderation $moderation */
    #[Query]
    public function untyped($moderation = Moderation::Muted): string
    {
        return $moderation->name ?? 'none';
    }

    #[Query]
    public function filtered(PostFilter $filter): string
    {
        return $filter->title . ' ' . $filter->moderation->name;
    }

    #[Query]
    public function filteredByDefault(PostFilter $filter = new PostFilter()): string
    {
        return $filter->title . ' ' . $filter->moderation->name;
    }
}
