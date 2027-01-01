<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InputOutputNameConflict\Controllers;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InputOutputNameConflict\Types\InAndOut;

class InAndOutController
{
    #[Query]
    public function testInAndOut(
        #[UseInputType('InAndOut')]
        InAndOut $inAndOut,
    ): InAndOut
    {
        return $inAndOut;
    }
}
