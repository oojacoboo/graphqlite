<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
class LoudPuppy extends Dog
{
    public function __construct(string $sound)
    {
        $this->sound = 'loud ' . $sound;
    }
}
