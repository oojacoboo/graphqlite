<?php

namespace TheCodingMachine\GraphQLite\Tests\Types;

use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\StringType;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassA;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Types\UnionType;

class UnionTypeTest extends AbstractQueryProvider
{
    public function testConstructor(): void
    {
        $unionType = new UnionType([$this->getTestObjectType(), $this->getTestObjectType2()], $this->getTypeMapper(), new NamingStrategy());
        $resolveInfo = $this->getMockBuilder(ResolveInfo::class)->disableOriginalConstructor()->getMock();
        $type = $unionType->resolveType(new TestObject('foo'), null, $resolveInfo);
        $this->assertSame($this->getTestObjectType(), $type);
        $type = $unionType->resolveType(new TestObject2('foo'), null, $resolveInfo);
        $this->assertSame($this->getTestObjectType2(), $type);
    }

    /** A field that returns ClassA has an interface type, because ClassB extends it */
    public function testClassWithAMappedChildClass(): void
    {
        $context = $this->createFactoryContext(namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\Types']);
        $classAType = $context->recursiveTypeMapper->mapClassToObjectType(ClassA::class);
        $unionType = new UnionType([$classAType, $this->getTestObjectType()], $context->recursiveTypeMapper, new NamingStrategy());

        $this->assertSame('ClassAInterface', $context->recursiveTypeMapper->mapClassToInterfaceOrType(ClassA::class)->name());
        $this->assertSame($classAType, $unionType->resolveType(new ClassA('foo'), null, $this->createStub(ResolveInfo::class)));
    }

    public function testException(): void
    {
        $unionType = new UnionType([$this->getTestObjectType(), $this->getTestObjectType2()], $this->getTypeMapper(), new NamingStrategy());
        $this->expectException(\InvalidArgumentException::class);
        $resolveInfo = $this->getMockBuilder(ResolveInfo::class)->disableOriginalConstructor()->getMock();
        $unionType->resolveType('foo', null, $resolveInfo);
    }

    public function testException2(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UnionType([new StringType()], $this->getTypeMapper(), new NamingStrategy());
    }
}
