<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiInputType;

#[Input]
class BookInput
{
    #[Field]
    public function setTitle(#[ApiInputType(inputType: 'String!')] string $title = 'none'): void
    {
    }

    // Optional in GraphQLite 9 too
    #[Field]
    public function setSubtitle(#[ApiInputType(inputType: 'String')] string $subtitle = 'none'): void
    {
    }

    // Required in GraphQLite 9 too
    #[Field]
    public function setGenre(#[ApiInputType(inputType: 'String!')] string $genre): void
    {
    }

    #[Field]
    public function setLanguage(#[UseInputType(inputType: 'String!')] string $language = 'fr'): void
    {
    }
}
