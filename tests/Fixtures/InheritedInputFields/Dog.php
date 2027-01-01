<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFields;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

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
