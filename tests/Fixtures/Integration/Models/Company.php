<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Company
{
    public function __construct(
         public readonly string $name
    ) {
    }
}
