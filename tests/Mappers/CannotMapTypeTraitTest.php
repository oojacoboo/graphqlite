<?php

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use ReflectionClass;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeId;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Types\FooExtendType;

class CannotMapTypeTraitTest extends AbstractQueryProvider
{

    public function testAddParamInfoSupphp74()
    {
        $e = CannotMapTypeException::createForType('Foo');
        $e->addParamInfo((new ReflectionClass('DateTime'))->getMethod('__construct')->getParameters()[0]);
        $e->addParamInfo((new ReflectionClass('DateTime'))->getMethod('__construct')->getParameters()[0]);

        $this->assertSame('For parameter $datetime, in DateTime::__construct, cannot map class "Foo" to a known GraphQL type. Check your TypeMapper configuration.', $e->getMessage());
    }

    public function testAddSourceFieldInfo()
    {
        $class = new ReflectionClass(TestTypeId::class);
        $sourceField = AttributeReader::first($class, SourceField::class);

        $e = CannotMapTypeException::createForType('Foo');
        $e->addSourceFieldInfo($class, $sourceField);
        $e->addSourceFieldInfo($class, $sourceField);

        $this->assertSame('For #[SourceField] "test" declared in "TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeId", cannot map class "Foo" to a known GraphQL type. Check your TypeMapper configuration.', $e->getMessage());
    }

    public function testAddExtendTypeInfo()
    {
        $class = new ReflectionClass(FooExtendType::class);
        $extendType = AttributeReader::first($class, ExtendType::class);

        $e = CannotMapTypeException::createForType('Foo');
        $e->addExtendTypeInfo($class, $extendType);
        $e->addExtendTypeInfo($class, $extendType);

        $this->assertSame('For #[ExtendType(class: "TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject")] attribute declared in class "TheCodingMachine\GraphQLite\Tests\Fixtures\Types\FooExtendType", cannot map class "Foo" to a known GraphQL type. Check your TypeMapper configuration.', $e->getMessage());
    }

    public function testAddReturnInfo()
    {
        $refMethod = (new ReflectionClass(__CLASS__))->getMethod('testAddReturnInfo');

        $e = CannotMapTypeException::createForType('Foo');
        $e->addReturnInfo($refMethod);
        $e->addReturnInfo($refMethod);

        $this->assertSame('For return type of TheCodingMachine\GraphQLite\Tests\Mappers\CannotMapTypeTraitTest::testAddReturnInfo, cannot map class "Foo" to a known GraphQL type. Check your TypeMapper configuration.', $e->getMessage());
    }
}
