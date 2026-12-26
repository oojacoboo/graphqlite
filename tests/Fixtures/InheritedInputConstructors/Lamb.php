<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Input;

/** Writes the property of the parent class through a setter of its own. */
#[Input]
class Lamb extends Sheep
{
    public function setRing(string $ring): void
    {
        $this->ring = 'set ' . $ring;
    }
}
