<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments;

use TheCodingMachine\GraphQLite\Annotations\Query;

final class BookController
{
    /** @return list<Book> */
    #[Query]
    public function books(): array
    {
        return [new Book('Dune'), new Book('Emma')];
    }

    #[Query]
    public function describe(BookInput $input): string
    {
        return 'described';
    }
}
