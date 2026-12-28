<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\InterfaceType;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Dog::class, name: 'DogSummary', default: false)]
class DogSummaryType
{
    #[Field]
    public function initial(Dog $dog): string
    {
        return 'R';
    }
}
