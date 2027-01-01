<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks;

use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;

/** Keeps the context that SchemaFactory passes to its factories. */
final class CapturingTypeMapperFactory implements TypeMapperFactoryInterface
{
    public FactoryContext $context;

    public function __construct(private readonly TypeMapperInterface|null $typeMapper = null)
    {
    }

    public function create(FactoryContext $context): TypeMapperInterface
    {
        $this->context = $context;

        return $this->typeMapper ?? new StaticTypeMapper();
    }
}
