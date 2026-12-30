<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiCost;

#[SourceField(name: 'chapters', attributes: [new ApiCost(complexity: 5)])]
abstract class Publication
{
    public function chapters(): int
    {
        return 12;
    }
}
