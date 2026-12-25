<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Comment
{
    public function __construct(
        private readonly string $text,
    ) {
    }

    #[Field]
    public function getText(): string
    {
        return $this->text;
    }
}
