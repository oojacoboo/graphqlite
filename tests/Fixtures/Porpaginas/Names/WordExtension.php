<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Names;

use Porpaginas\Result;
use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

#[ExtendType(name: 'PorpaginasResult_String')]
class WordExtension
{
    #[Field]
    public function total(Result $result): int
    {
        return $result->count();
    }
}
