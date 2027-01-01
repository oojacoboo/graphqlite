<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFields;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input]
#[Input(name: 'PuppyUpdateInput')]
class Puppy extends Dog
{
    #[Field]
    public function setTag(string $tag = 'none'): void
    {
        $this->tag = 'own ' . $tag;
    }
}
