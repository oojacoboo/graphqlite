<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ClassMapping\InputAndNamedType;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ReportController
{
    #[Query]
    public function report(): Report
    {
        return new Report();
    }
}
