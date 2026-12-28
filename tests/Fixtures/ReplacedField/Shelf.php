<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ReplacedField;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[SourceField(name: 'sourced')]
class Shelf
{
    #[Field]
    public string $property = 'property';

    #[Field]
    public function method(): string
    {
        return 'method';
    }

    #[Field]
    #[Relabeled]
    public function directive(): string
    {
        return 'directive';
    }

    /** Left out by a middleware in one of the tests */
    #[Field]
    public function hidden(): string
    {
        return 'hidden';
    }

    public function sourced(): string
    {
        return 'sourced';
    }
}
