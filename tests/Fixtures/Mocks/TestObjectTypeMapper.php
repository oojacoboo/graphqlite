<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks;

use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\Type;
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

    public function getSupportedClasses(): array
    {
        return [TestObject::class, TestObject2::class];
    }

    public function mapClassToType(string $className): MutableInterface|null
    {
        return match ($className) {
            TestObject::class => $this->testObjectType,
            TestObject2::class => $this->testObjectType2,
            default => null,
        };
    }

    public function mapClassToInputType(string $className): ResolvableMutableInputInterface|null
    {
        return $className === TestObject::class ? $this->inputTestObjectType : null;
    }

    public function mapNameToType(string $typeName): (Type&NamedType)|null
    {
        return match ($typeName) {
            'TestObject' => $this->testObjectType,
            'TestObject2' => $this->testObjectType2,
            'TestObjectInput' => $this->inputTestObjectType,
            default => null,
        };
    }
}
