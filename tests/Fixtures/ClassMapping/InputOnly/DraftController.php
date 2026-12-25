<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputOnly;

use TheCodingMachine\GraphQLite\Annotations\Query;

class DraftController
{
    #[Query]
    public function draft(): Draft
    {
        return new Draft();
    }
}
