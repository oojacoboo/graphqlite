<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
interface Owned
{
    #[Field]
    public function getOwner(): string;

    #[Field(description: 'What the owner calls it')]
    public function getName(): string;
}
