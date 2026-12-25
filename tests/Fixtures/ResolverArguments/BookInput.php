<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

/** Setters whose arguments, or whose returned value, cannot be used */
#[Input]
final class BookInput
{
    /** No field gives the language a value */
    #[Field]
    public function setTitle(string|null $title, string $language): void
    {
    }

    #[Field]
    public function setFirstPage(Page|null $firstPage, Page|null $lastPage): void
    {
    }

    #[Field]
    public function setLastPage(Page|null $lastPage): void
    {
    }

    /** @param list<string>|null $tags */
    #[Field]
    public function setTags(array|null $tags): string
    {
        return 'saved';
    }
}
