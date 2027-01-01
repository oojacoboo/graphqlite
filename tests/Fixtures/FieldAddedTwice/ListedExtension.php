<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;

/** Has one getSourceFields() for all the classes below, which may differ in the guard. */
abstract class ListedExtension implements FromSourceFieldsInterface
{
    /** @return list<object> */
    abstract protected function getGuards(): array;

    /** @return SourceField[] */
    public function getSourceFields(): array
    {
        return [new SourceField(name: 'taxId', attributes: $this->getGuards())];
    }
}
