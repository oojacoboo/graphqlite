<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use DateTime;
use TheCodingMachine\GraphQLite\Attributes\Query;

class TestControllerWithParamDateTime
{
    #[Query]
    public function test(DateTime $dateTime): string
    {
        return 'foo';
    }
}
