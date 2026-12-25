<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Attributes;

use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\SourceField;

#[SourceField(name: 'baz')]
class ParentType {

}

#[Type(class: TestType::class)]
#[SourceField(name: 'foo')]
#[SourceField(name: 'bar')]
class TestType extends ParentType
{
    public string $foo = '';
    public string $bar = '';
    public string $baz = '';

    #[Field]
    public function getField(): string {
        return '';
    }
}

