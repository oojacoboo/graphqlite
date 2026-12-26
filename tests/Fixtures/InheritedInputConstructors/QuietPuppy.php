<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class QuietPuppy extends Dog
{
    public function __construct(string $sound = 'quiet')
    {
        $this->sound = $sound;
    }
}
