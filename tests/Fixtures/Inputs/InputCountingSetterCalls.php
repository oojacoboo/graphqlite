<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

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
