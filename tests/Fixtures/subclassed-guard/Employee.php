<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Employee
{
    #[Field]
    #[AdminOnly]
    public string $salary = 'guarded salary';

    #[Query]
    public function employee(): self
    {
        return $this;
    }
}
