<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks;

use Closure;
use TheCodingMachine\GraphQLite\Mappers\TypeExtenderInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

/** Maps no class, and passes every type and input type to a callback with the class or name it is asked about. */
final class TestTypeExtender implements TypeMapperInterface, TypeExtenderInterface
{
    /** @param Closure(string, MutableInterface|ResolvableMutableInputInterface): void $callback */
    public function __construct(private readonly Closure $callback)
    {
    }

    public function getSupportedClasses(): array
    {
        return [];
    }

    public function mapClassToType(string $className): null
    {
        return null;
    }

    public function mapClassToInputType(string $className): null
    {
        return null;
    }

    public function mapNameToType(string $typeName): null
    {
        return null;
    }

    public function extendTypeForClass(string $className, MutableInterface $type): void
    {
        ($this->callback)($className, $type);
    }

    public function extendTypeForName(string $typeName, MutableInterface $type): void
    {
        ($this->callback)($typeName, $type);
    }

    public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
    {
        ($this->callback)($typeName, $type);
    }
}
