<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InputOutputNameConflict\Types;

use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(name: 'InAndOut')]
class InAndOut
{
    public function __construct(private string $value)
    {
    }

    #[Field]
    public function getValue(): string
    {
        return $this->value;
    }

    #[Factory(name: 'InAndOut')]
    public static function create(string $value): self
    {
        return new self($value);
    }
}
