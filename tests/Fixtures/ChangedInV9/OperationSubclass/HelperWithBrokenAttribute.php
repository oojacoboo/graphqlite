<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\OperationSubclass;

use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;

class HelperWithBrokenAttribute
{
    #[Broken]
    public function help(): void
    {
    }
}
