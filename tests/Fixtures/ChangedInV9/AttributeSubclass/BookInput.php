<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiInputType;

#[ApiInput]
class BookInput
{
    // Optional, where the attribute itself makes the field required
    #[Field]
    public function setTitle(#[ApiInputType(inputType: 'String!')] string $title = 'none'): void
    {
    }

    #[Field]
    public function setLanguage(#[UseInputType(inputType: 'String!')] string $language = 'fr'): void
    {
    }
}
