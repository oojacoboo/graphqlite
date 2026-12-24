<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\PorpaginasExtension;

use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

#[ExtendType(name: 'PorpaginasResult_Item')]
class ItemResultExtension
{
    #[Field]
    public function total(Result $result): int
    {
        return $result->count();
    }
}
