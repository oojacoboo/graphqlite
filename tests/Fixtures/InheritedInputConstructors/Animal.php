<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputConstructors;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

#[Input]
class Animal
{
    #[Field]
    public string $sound = 'none';

    #[Field]
    public string $tag = 'none';

    public string $coat = 'none';

    public string $microchip = 'none';

    #[Field(name: 'color')]
    public function setCoat(string $color = 'none'): void
    {
        $this->coat = $color;
    }

    #[Field(name: 'chip')]
    public function setMicrochip(string $chip = 'none'): void
    {
        $this->microchip = $chip;
    }
}
