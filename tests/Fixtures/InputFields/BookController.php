<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields;

use TheCodingMachine\GraphQLite\Annotations\Query;

final class BookController
{
    #[Query]
    public function describe(BookInput $book): string
    {
        return $book->promoted;
    }

    #[Query]
    public function find(ShelfInput $shelf): string
    {
        return $shelf->publisher::class;
    }
}
