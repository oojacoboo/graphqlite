<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
interface Owned
{
    #[Field]
    public function getOwner(): string;

    #[Field(description: 'What the owner calls it')]
    public function getName(): string;
}
