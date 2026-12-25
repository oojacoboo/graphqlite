<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

use TheCodingMachine\GraphQLite\Annotations\Factory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Traced;

#[Traced('first')]
final class AuthorFactory
{
    #[Factory]
    public static function author(string $name): Author
    {
        return new Author($name);
    }
}
