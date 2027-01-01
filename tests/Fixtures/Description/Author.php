<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Description;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

/**
 * Author docblock that SHOULD populate the schema description when docblock fallback is enabled
 * and no explicit description was provided on the #[Type] attribute.
 */
#[Type(name: 'Author')]
class Author
{
    public function __construct(
        private readonly string $name,
    ) {
    }

    /**
     * Docblock summary that should populate the field description via the fallback path.
     */
    #[Field]
    public function getName(): string
    {
        return $this->name;
    }
}
