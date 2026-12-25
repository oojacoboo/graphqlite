<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Costly;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Tagged;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Traced;

final class BookController
{
    #[Query]
    #[Traced('first')]
    #[Security("is_granted('READ')")]
    #[Logged]
    #[Cost(complexity: 3)]
    #[Tagged]
    #[Traced('second')]
    public function book(): Book
    {
        Trace::$calls[] = 'resolver';

        return new Book();
    }

    #[Query]
    public function describe(BookInput $input): string
    {
        return $input->getTitle();
    }

    #[Query]
    public function author(Author $author): string
    {
        return $author->name;
    }

    #[Query]
    #[Traced('first')]
    public function renamed(): string
    {
        return 'renamed';
    }

    #[Query]
    #[Costly]
    #[Cost(complexity: 3)]
    public function costly(): string
    {
        return 'costly';
    }
}
