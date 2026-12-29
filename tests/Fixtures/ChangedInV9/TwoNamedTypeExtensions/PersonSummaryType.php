<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Person::class, name: 'PersonSummary', default: false)]
class PersonSummaryType
{
    #[Field]
    public function initial(Person $person): string
    {
        return $person->name[0];
    }
}
