<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;

#[Type(class: TestObject::class)]
class TestTypeWithSourceFieldInterface implements FromSourceFieldsInterface
{
    /**
     * Dynamically returns the array of source fields to be fetched from the original object.
     *
     * @return SourceField[]
     */
    public function getSourceFields(): array
    {
        return [
            new SourceField(name: 'test'),
        ];
    }
}
