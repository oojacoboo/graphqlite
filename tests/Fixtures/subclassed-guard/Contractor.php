<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Contractor
{
    #[Field]
    public string $salary = 'open salary';

    #[Query]
    public function contractor(): self
    {
        return $this;
    }
}
