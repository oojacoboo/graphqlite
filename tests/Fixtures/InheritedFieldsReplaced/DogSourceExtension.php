<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;

/** Replaces a field with one that no attribute declares. */
#[ExtendType(class: Dog::class)]
class DogSourceExtension implements FromSourceFieldsInterface
{
    /** @return SourceField[] */
    public function getSourceFields(): array
    {
        return [new SourceField(name: 'cost', sourceName: 'guardedCost', attributes: [new Logged()])];
    }
}
