<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks;

use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

/** Maps TestObject and TestObject2 to the types it is given. */
final class TestObjectTypeMapper implements TypeMapperInterface
{
    public function __construct(
        private readonly MutableObjectType $testObjectType,
        private readonly MutableObjectType $testObjectType2,
        private readonly MockResolvableInputObjectType $inputTestObjectType,
    ) {
    }

    public function mapClassToType(string $className, OutputType|null $subType): MutableInterface
    {
        if ($className === TestObject::class) {
            return $this->testObjectType;
        }

        if ($className === TestObject2::class) {
            return $this->testObjectType2;
        }

        throw CannotMapTypeException::createForType($className);
    }

    public function mapClassToInputType(string $className): ResolvableMutableInputInterface
    {
        if ($className === TestObject::class) {
            return $this->inputTestObjectType;
        }

        throw CannotMapTypeException::createForInputType($className);
    }

    public function canMapClassToType(string $className): bool
    {
        return $className === TestObject::class || $className === TestObject2::class;
    }

    public function canMapClassToInputType(string $className): bool
    {
        return $className === TestObject::class || $className === TestObject2::class;
    }

    public function getSupportedClasses(): array
    {
        return [TestObject::class, TestObject2::class];
    }

    public function mapNameToType(string $typeName): Type&NamedType
    {
        return match ($typeName) {
            'TestObject' => $this->testObjectType,
            'TestObject2' => $this->testObjectType2,
            'TestObjectInput' => $this->inputTestObjectType,
            default => throw CannotMapTypeException::createForName($typeName),
        };
    }

    public function canMapNameToType(string $typeName): bool
    {
        return $typeName === 'TestObject' || $typeName === 'TestObject2' || $typeName === 'TestObjectInput';
    }

    public function canExtendTypeForClass(string $className, MutableInterface $type): bool
    {
        return false;
    }

    public function extendTypeForClass(string $className, MutableInterface $type): void
    {
        throw CannotMapTypeException::createForExtendType($className, $type);
    }

    public function canExtendTypeForName(string $typeName, MutableInterface $type): bool
    {
        return false;
    }

    public function extendTypeForName(string $typeName, MutableInterface $type): void
    {
        throw CannotMapTypeException::createForExtendName($typeName, $type);
    }

    public function canDecorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): bool
    {
        return false;
    }

    public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
    {
        throw CannotMapTypeException::createForDecorateName($typeName, $type);
    }
}
