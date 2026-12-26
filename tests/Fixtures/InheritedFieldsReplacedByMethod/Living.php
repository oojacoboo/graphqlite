<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplacedByMethod;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
abstract class Living
{
    #[Field]
    public string $habitat = 'open';
}
