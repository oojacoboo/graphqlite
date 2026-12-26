<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;

#[Input]
class Dog extends Animal
{
    #[Field]
    #[Logged]
    public function setSound(string $sound = 'none'): void
    {
        $this->sound = $sound;
    }

    #[Field]
    #[Logged]
    public function setTeeth(string $teeth = 'none'): void
    {
        $this->teeth = $teeth;
    }

    #[Field]
    #[Logged]
    public function setTag(string $tag = 'none'): void
    {
        $this->tag = $tag;
    }
}
