<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

/** Its input type comes from BookFilterFactory. */
class BookFilter
{
    public int $limit = 10;

    public function __construct(public readonly string $title)
    {
    }
}
