<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Root;

/**
 * Class in charge of creating a root type mapper.
 * Since root type mappers are chained, the "create" function passes the next root type mapper down the chain
 */
interface RootTypeMapperFactoryInterface
{
    /**
     * GraphQLite 9 passes a FactoryContext; type `RootTypeMapperFactoryContext|FactoryContext $context` to support
     * both versions.
     */
    public function create(RootTypeMapperInterface $next, RootTypeMapperFactoryContext $context): RootTypeMapperInterface;
}
