<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ReplacedField;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Type;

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
