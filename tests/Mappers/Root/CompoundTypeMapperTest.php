<?php

namespace TheCodingMachine\GraphQLite\Tests\Mappers\Root;

use InvalidArgumentException;
use TheCodingMachine\GraphQLite\Mappers\Root\CompoundTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\FinalRootTypeMapper;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\String_;
use ReflectionMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\NamingStrategy;

class CompoundTypeMapperTest extends AbstractQueryProvider
{
    public function testException1()
    {
        $compoundTypeMapper = new CompoundTypeMapper(
            new FinalRootTypeMapper($this->getTypeMapper()),
            new FinalRootTypeMapper($this->getTypeMapper()),
            new NamingStrategy(),
            $this->getTypeRegistry(),
            $this->getTypeMapper()
        );

        $this->expectException(InvalidArgumentException::class);
        $compoundTypeMapper->toGraphQLOutputType(new Compound([]), null, new ReflectionMethod(__CLASS__, 'testException1'), new DocBlock());
    }

    public function testException2()
    {
        $compoundTypeMapper = new CompoundTypeMapper(
            new FinalRootTypeMapper($this->getTypeMapper()),
            new FinalRootTypeMapper($this->getTypeMapper()),
            new NamingStrategy(),
            $this->getTypeRegistry(),
            $this->getTypeMapper()
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Iterable compound type cannot be alone in the compound.');
        $compoundTypeMapper->toGraphQLOutputType(new Compound([new Iterable_()]), null, new ReflectionMethod(__CLASS__, 'testException1'), new DocBlock());
    }

    public function testException3()
    {
        $compoundTypeMapper = $this->getRootTypeMapper();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('the value must be iterable, but its computed GraphQL type (String) is not a list.');
        $compoundTypeMapper->toGraphQLOutputType(new Compound([new Iterable_(), new String_()]), null, new ReflectionMethod(__CLASS__, 'testException1'), new DocBlock());
    }

    #[DataProvider('refusedCompoundsProvider')]
    public function testRefusedCompounds(string $phpdocType, string $expectedMessage): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage($expectedMessage);
        $this->getRootTypeMapper()->toGraphQLOutputType(self::resolveType($phpdocType), null, new ReflectionMethod(__CLASS__, 'testRefusedCompounds'), new DocBlock());
    }

    public static function refusedCompoundsProvider(): iterable
    {
        yield 'iterable class with two arrays' => [
            '\ArrayObject|array<int>|array<string>',
            '"\ArrayObject" is iterable. Please provide a more specific type. For instance: \ArrayObject|User[].',
        ];
        // A generic iterable names its items, so other union members are not used as its item type
        yield 'generic iterable or bool' => [
            \sprintf('\ArrayObject<int, %s>|bool', TestObject::class),
            'in GraphQL, you can only use union types between objects. These types cannot be used in union types: [TestObject!]!, Boolean!',
        ];
        yield 'generic iterable or object' => [
            \sprintf('\ArrayObject<int, %s>|%s', TestObject::class, TestObject2::class),
            'in GraphQL, you can only use union types between objects. These types cannot be used in union types: [TestObject!]!, TestObject2!',
        ];
        yield 'generic iterable or array' => [
            \sprintf('\ArrayObject<int, %s>|%s[]', TestObject::class, TestObject2::class),
            'in GraphQL, you can only use union types between objects. These types cannot be used in union types: [TestObject!]!, [TestObject2!]!',
        ];
        yield 'void or object' => [
            'void|' . TestObject::class,
            'in GraphQL, you can only use union types between objects. These types cannot be used in union types: Void, TestObject!',
        ];
    }

    public function testIterableClassWithNullableItems(): void
    {
        $type = $this->getRootTypeMapper()->toGraphQLOutputType(self::resolveType('\ArrayObject|array<int|null>'), null, new ReflectionMethod(__CLASS__, 'testIterableClassWithNullableItems'), new DocBlock());

        $this->assertSame('[Int]!', $type->toString());
    }

    public function testIterableClassWithoutAnInputType(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('cannot map class "ArrayObject" to a known GraphQL input type.');
        $this->getRootTypeMapper()->toGraphQLInputType(self::resolveType('\ArrayObject|int[]'), null, 'foo', new ReflectionMethod(__CLASS__, 'testIterableClassWithoutAnInputType'), new DocBlock());
    }
}
