<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;

#[Input(name: 'LabelInput')]
class LabelInput
{
    #[Field]
    public string $text;
}
