<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields;

use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

final class Publisher
{
    /** The city is published as optional, but the factory needs it */
    #[Factory]
    public static function create(#[UseInputType('String')] string $city): self
    {
        return new self();
    }
}
