<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class InputCountingSetterCalls
{
    public int $calls = 0;

    #[Field]
    public function setName(string $name): void
    {
        $this->calls++;
    }
}
