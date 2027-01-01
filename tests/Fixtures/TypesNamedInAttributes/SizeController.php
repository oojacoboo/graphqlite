<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\TypesNamedInAttributes;

use TheCodingMachine\GraphQLite\Attributes\Query;

/** Uses the enum by its class. */
class SizeController
{
    #[Query]
    public function size(): Size
    {
        return Size::Small;
    }
}
