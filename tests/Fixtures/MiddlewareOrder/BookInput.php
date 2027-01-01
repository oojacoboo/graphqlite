<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Tagged;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives\Traced;

#[Input(description: 'A book to describe')]
#[Traced('first')]
#[Tagged]
#[Traced('second')]
final class BookInput
{
    private string $title = '';

    #[Field]
    #[Traced('first')]
    #[Security("is_granted('WRITE')")]
    #[Logged]
    #[Tagged]
    #[Traced('second')]
    public function setTitle(string $title): void
    {
        Trace::$calls[] = 'resolver';
        $this->title = $title;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
