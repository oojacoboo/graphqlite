<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ReplacedField;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

#[Input]
class ShelfInput
{
    #[Field]
    public string $inputProperty;

    private string $setter = '';

    #[Field]
    public function setInputSetter(string $inputSetter): void
    {
        $this->setter = $inputSetter;
    }

    public function describe(): string
    {
        return $this->inputProperty . ' ' . $this->setter;
    }
}
