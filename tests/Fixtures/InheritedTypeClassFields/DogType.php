<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\SourceFieldInterface;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;

#[Type(class: Dog::class)]
#[SourceField(name: 'name')]
class DogType implements FromSourceFieldsInterface
{
    /** @return SourceFieldInterface[] */
    public function getSourceFields(): array
    {
        return [new SourceField(name: 'breed')];
    }

    #[Field]
    public function getSound(Dog $dog): string
    {
        return 'open';
    }

    #[Field]
    public function getLabel(Dog $dog): string
    {
        return $this->label();
    }

    protected function label(): string
    {
        return 'a dog';
    }
}
