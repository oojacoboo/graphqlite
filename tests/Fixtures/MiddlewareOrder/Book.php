<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Tagged;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Traced;

#[Type(description: 'A book')]
#[Traced('first')]
#[Tagged]
#[Traced('second')]
final class Book
{
    #[Field]
    public string $title = 'Dune';
}
