<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAcross;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

/** Extends the type class of Animal, while the type of Dog is on Dog itself. */
#[Type(class: Puppy::class)]
class PuppyType extends AnimalType
{
    /** @return SourceField[] */
    public function getSourceFields(): array
    {
        return [];
    }
}
