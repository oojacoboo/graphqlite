<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputOnly;

use TheCodingMachine\GraphQLite\Attributes\Query;

class DraftController
{
    #[Query]
    public function draft(): Draft
    {
        return new Draft();
    }
}
