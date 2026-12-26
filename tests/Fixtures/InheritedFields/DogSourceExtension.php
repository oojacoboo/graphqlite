<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\SourceFieldInterface;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;

/** Replaces a field with one that no attribute declares. */
#[ExtendType(class: Dog::class)]
class DogSourceExtension implements FromSourceFieldsInterface
{
    /** @return SourceFieldInterface[] */
    public function getSourceFields(): array
    {
        return [new SourceField(name: 'cost', sourceName: 'guardedCost', annotations: [new Logged()])];
    }
}
