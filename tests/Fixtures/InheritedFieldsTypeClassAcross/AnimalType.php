<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAcross;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;

#[Type(class: Animal::class)]
#[SourceField(name: 'tail')]
class AnimalType implements FromSourceFieldsInterface
{
    #[Field]
    public function getSound(Animal $animal): string
    {
        return $animal->sound;
    }

    #[Field]
    public function getCoat(Animal $animal): string
    {
        return $animal->coat;
    }

    /** @return SourceField[] */
    public function getSourceFields(): array
    {
        return [new SourceField(name: 'tail', attributes: [new Logged()])];
    }
}
