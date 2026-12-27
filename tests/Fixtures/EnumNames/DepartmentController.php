<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNames;

use TheCodingMachine\GraphQLite\Attributes\Query;

class DepartmentController
{
    #[Query]
    public function department(): Department
    {
        return new Department();
    }
}
