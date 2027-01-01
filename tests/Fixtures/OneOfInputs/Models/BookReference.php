<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models;

final class BookReference
{
    public function __construct(
        public readonly string|null $isbn,
        public readonly string|null $title,
    ) {
    }
}
