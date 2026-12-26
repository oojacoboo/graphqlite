<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

#[Input]
#[Input(name: 'PuppyUpdateInput', update: true)]
class Puppy extends Dog
{
    #[Field]
    public function setTag(string $tag = 'none'): void
    {
        $this->tag = 'own ' . $tag;
    }
}
